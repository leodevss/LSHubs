<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Contagem de visitas do Hub por dia e por aparelho (celular x computador).
 * Tablet conta como celular (é o jeito que a pessoa usa: na mão, tocando).
 */
class HubVisits
{
    /** Robôs, buscadores e o "prévia de link" do WhatsApp/Instagram/Facebook não são visita de gente. */
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|facebot|whatsapp|instagram.*bot|telegrambot|discordbot|curl|wget|python|headless|lighthouse|pingdom|uptime/i';

    public static function deviceFrom(?string $userAgent): ?string
    {
        $ua = (string) $userAgent;
        if ($ua === '' || preg_match(self::BOTS, $ua)) {
            return null;
        }

        return preg_match('/Mobi|Android|iPhone|iPad|iPod|Windows Phone|Opera Mini/i', $ua) ? 'mobile' : 'desktop';
    }

    public static function record(Tenant $tenant, ?string $userAgent): void
    {
        $device = self::deviceFrom($userAgent);
        if (! $device) {
            return;
        }

        try {
            $date = now()->toDateString();
            DB::table('hub_visit_stats')->insertOrIgnore(['tenant_id' => $tenant->id, 'date' => $date, 'mobile' => 0, 'desktop' => 0]);
            DB::table('hub_visit_stats')->where('tenant_id', $tenant->id)->where('date', $date)->increment($device);
        } catch (\Throwable $e) {
            report($e); // estatística nunca derruba o Hub
        }
    }

    /**
     * @return array{mobile: int, desktop: int, total: int, mobile_pct: int}|null  null = ainda sem dados
     */
    public static function summary(?Tenant $tenant = null, int $days = 30): ?array
    {
        $row = DB::table('hub_visit_stats')
            ->when($tenant, fn ($q) => $q->where('tenant_id', $tenant->id))
            ->where('date', '>=', now()->subDays($days - 1)->toDateString())
            ->selectRaw('coalesce(sum(mobile), 0) as mobile, coalesce(sum(desktop), 0) as desktop')
            ->first();

        $mobile = (int) ($row->mobile ?? 0);
        $desktop = (int) ($row->desktop ?? 0);
        $total = $mobile + $desktop;

        return $total ? ['mobile' => $mobile, 'desktop' => $desktop, 'total' => $total, 'mobile_pct' => (int) round($mobile / $total * 100)] : null;
    }
}
