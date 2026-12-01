<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Wraps the self-hosted Evolution API (WhatsApp bridge). One shared server
 * hosts every tenant's "instance" -- each lojista's own connected WhatsApp
 * number -- named after their subdomain, so instance names never collide.
 */
class EvolutionApiClient
{
    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.evolution.url'))
            ->withHeaders(['apikey' => config('services.evolution.key')])
            ->acceptJson();
    }

    public static function instanceNameFor(Tenant $tenant): string
    {
        return $tenant->subdomain;
    }

    /**
     * Null if the instance doesn't exist yet (not yet connected once).
     */
    public function status(Tenant $tenant): ?array
    {
        $response = $this->http()->get('/instance/connectionState/'.self::instanceNameFor($tenant));

        if ($response->failed()) {
            return null;
        }

        return [
            'state' => $response->json('instance.state'),
        ];
    }

    /**
     * Creates the instance (idempotent-ish -- Evolution errors if it already
     * exists, which callers should treat the same as "already exists").
     */
    public function createInstance(Tenant $tenant): void
    {
        $this->http()->post('/instance/create', [
            'instanceName' => self::instanceNameFor($tenant),
            'integration' => 'WHATSAPP-BAILEYS',
            'qrcode' => true,
        ]);
    }

    /**
     * Base64 PNG data URI of a fresh QR code, or null if already connected
     * (Evolution has nothing to return once paired).
     */
    public function qrCode(Tenant $tenant): ?string
    {
        $response = $this->http()->get('/instance/connect/'.self::instanceNameFor($tenant));

        return $response->json('base64');
    }

    public function disconnect(Tenant $tenant): void
    {
        $this->http()->delete('/instance/logout/'.self::instanceNameFor($tenant));
    }

    public function sendText(Tenant $tenant, string $number, string $text): bool
    {
        $resolved = $this->resolveWhatsAppNumber($tenant, $number);

        if (! $resolved) {
            return false;
        }

        // Sem prévia de link: a mensagem chega como texto de conversa, não
        // como um cartão com a foto/capa do Hub da loja.
        $response = $this->http()->post('/message/sendText/'.self::instanceNameFor($tenant), [
            'number' => $resolved,
            'text' => $text,
            'linkPreview' => false,
        ]);

        return $response->successful();
    }

    /**
     * Brazilian mobile numbers are ambiguous between the old 8-digit format
     * and the current 9-digit one (an extra leading "9" after the DDD) --
     * which one is actually registered on WhatsApp varies by carrier/region
     * regardless of what a customer types today, and sending to the wrong
     * one fails silently (Evolution accepts the call, nothing arrives). This
     * asks WhatsApp itself which variant is real before sending.
     */
    private function resolveWhatsAppNumber(Tenant $tenant, string $rawNumber): ?string
    {
        $digits = preg_replace('/\D/', '', $rawNumber);

        if (! str_starts_with($digits, '55')) {
            $digits = '55'.$digits;
        }

        $candidates = [$digits];

        // 55 + DDD(2) + 9 + 8 digits = 13 -- the alternate drops that 9.
        if (strlen($digits) === 13 && $digits[4] === '9') {
            $candidates[] = substr($digits, 0, 4).substr($digits, 5);
        // 55 + DDD(2) + 8 digits = 12 -- the alternate adds a 9 after the DDD.
        } elseif (strlen($digits) === 12) {
            $candidates[] = substr($digits, 0, 4).'9'.substr($digits, 4);
        }

        $response = $this->http()->post('/chat/whatsappNumbers/'.self::instanceNameFor($tenant), [
            'numbers' => $candidates,
        ]);

        if ($response->failed()) {
            return $candidates[0];
        }

        foreach ($response->json() ?? [] as $result) {
            if ($result['exists'] ?? false) {
                // The "number" field just echoes back whichever candidate was
                // checked -- confirmed empirically against a real connected
                // instance, checking both the 9-digit and 8-digit variants
                // of the same real account returned exists:true for both,
                // each with "number" equal to its own input. The "jid" is
                // what actually reflects the account WhatsApp resolved to.
                $jid = $result['jid'] ?? null;

                if ($jid) {
                    return explode('@', $jid)[0];
                }
            }
        }

        return null;
    }
}
