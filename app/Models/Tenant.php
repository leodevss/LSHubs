<?php

namespace App\Models;

use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'name', 'daily_summary_enabled', 'daily_summary_phone', 'appointment_reminders_enabled', 'reviews_enabled', 'review_reward', 'review_reward_days', 'reviews_auto_publish', 'hub_tagline', 'hub_about', 'hub_specialties', 'hub_city', 'hub_cover_path', 'hub_assistant_enabled', 'instagram_handle', 'website_url', 'instagram_as_primary_name', 'instagram_hide_store_name', 'slug', 'subdomain', 'custom_domain', 'custom_domain_verified_at',
    'status', 'plan_tier', 'asaas_api_key', 'asaas_environment', 'asaas_webhook_token',
    'late_fine_percentage', 'late_interest_percentage',
    'whatsapp_sender_number', 'appointment_confirmation_message', 'google_maps_url', 'latitude', 'longitude', 'logo_path',
    'document_number', 'state_registration', 'letterhead_address',
    'trial_ends_at', 'subscription_active_until', 'lifetime_access', 'onboarding_dismissed_at', 'business_type', 'platform_asaas_customer_id',
    'referral_code', 'referred_by_tenant_id', 'referral_reward_granted_at', 'appointment_reschedule_message',
    'invoice_reminder_message', 'invoice_generated_message', 'catalog_show_prices',
    'payment_receipt_enabled', 'payment_receipt_message',
])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Os mesmos padrões do banco, também na memória: um lojista recém-criado
     * (Tenant::create / factory) usado na mesma requisição não pode ver
     * "vazio" onde o banco diria "ligado" -- catalog_show_prices vazio virava
     * modo vitrine e o checkout do catálogo parava de criar pedidos.
     */
    protected $attributes = [
        'status' => 'active',
        'plan_tier' => 'standard',
        'asaas_environment' => 'sandbox',
        'catalog_show_prices' => true,
        'hub_visits_count' => 0,
        'instagram_as_primary_name' => false,
        'instagram_hide_store_name' => false,
        'lifetime_access' => false,
        'hub_assistant_enabled' => false,
    ];

    protected function casts(): array
    {
        return [
            'custom_domain_verified_at' => 'datetime',
            'asaas_api_key' => 'encrypted',
            'asaas_webhook_token' => 'encrypted',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'trial_ends_at' => 'datetime',
            'subscription_active_until' => 'datetime',
            'lifetime_access' => 'boolean',
            'payment_receipt_enabled' => 'boolean',
            'hub_assistant_enabled' => 'boolean',
            'onboarding_dismissed_at' => 'datetime',
            'referral_reward_granted_at' => 'datetime',
            'catalog_show_prices' => 'boolean',
            'instagram_as_primary_name' => 'boolean',
            'instagram_hide_store_name' => 'boolean',
            'reviews_enabled' => 'boolean',
            'daily_summary_enabled' => 'boolean',
            'appointment_reminders_enabled' => 'boolean',
            'reviews_auto_publish' => 'boolean',
        ];
    }

    /**
     * Every tenant gets a referral code the moment it's created, whether or
     * not it ever refers anyone -- so the "Indique e Ganhe" screen always
     * has something to show, with no separate opt-in step.
     */
    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant): void {
            if (! $tenant->referral_code) {
                $tenant->referral_code = static::generateUniqueReferralCode();
            }
        });
    }

    private static function generateUniqueReferralCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (static::where('referral_code', $code)->exists());

        return $code;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function hubModuleSetting(): HasOne
    {
        return $this->hasOne(HubModuleSetting::class);
    }

    public function hubLinks(): HasMany
    {
        return $this->hasMany(HubLink::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(TenantModule::class);
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'referred_by_tenant_id');
    }

    /** Other tenants who signed up using THIS tenant's referral code. */
    public function referrals(): HasMany
    {
        return $this->hasMany(Tenant::class, 'referred_by_tenant_id');
    }

    /** "lshubs.com" a partir de "https://www.lshubs.com/" -- o texto da pílula "Site" no Hub. */
    public function websiteHost(): ?string
    {
        if (! filled($this->website_url)) {
            return null;
        }

        $host = parse_url($this->website_url, PHP_URL_HOST) ?: $this->website_url;

        return preg_replace('/^www\./i', '', $host);
    }

    public function hasModule(string $key): bool
    {
        return $this->modules->contains('module_key', $key);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasAsaasConfigured(): bool
    {
        return filled($this->asaas_api_key);
    }

    public function isPremium(): bool
    {
        return $this->plan_tier === 'premium';
    }

    /** Domínio próprio é um recurso do plano Premium -- mesma faixa que já remove o selo "Feito com LSHubs". */
    public function canUseCustomDomain(): bool
    {
        return $this->isPremium();
    }

    public function hasVerifiedCustomDomain(): bool
    {
        return filled($this->custom_domain) && $this->custom_domain_verified_at !== null;
    }

    /**
     * Gate for the Admin panel (EnsureSubscriptionActive) -- true during the
     * free trial OR while a paid subscription period is still running. The
     * public Hub and client portal never check this: only the lojista's own
     * management screens are affected by a lapsed subscription.
     */
    public function hasActiveAccess(): bool
    {
        if ($this->isLifetime()) {
            return true;
        }

        $now = now();

        return ($this->trial_ends_at && $now->lt($this->trial_ends_at))
            || ($this->subscription_active_until && $now->lt($this->subscription_active_until));
    }

    /** Plano vitalício: sem mensalidade, sem cobrança e sem data de vencimento. */
    public function isLifetime(): bool
    {
        return (bool) $this->lifetime_access;
    }

    public function isOnTrial(): bool
    {
        return $this->trial_ends_at && now()->lt($this->trial_ends_at);
    }

    public function trialDaysRemaining(): int
    {
        // Carbon 3's diffInDays() returns a float; this method promises int.
        return $this->trial_ends_at ? (int) now()->diffInDays($this->trial_ends_at) : 0;
    }

    /**
     * Sem módulo -> "Hub Simples"; 1 módulo -> "Hub Essencial"; 2 ou mais ->
     * "Hub Completo". Faixas fixas, sem soma por módulo.
     *
     * @param  array<int, string>  $moduleKeys
     */
    public static function priceFor(array $moduleKeys): float
    {
        return match (true) {
            count($moduleKeys) === 0 => (float) config('modules.hub_simple_price'),
            count($moduleKeys) === 1 => (float) config('modules.hub_essential_price'),
            default => (float) config('modules.base_price'),
        };
    }

    /** @param  array<int, string>  $moduleKeys */
    public static function planNameFor(array $moduleKeys): string
    {
        return match (true) {
            count($moduleKeys) === 0 => 'Hub Simples',
            count($moduleKeys) === 1 => 'Hub Essencial',
            default => 'Hub Completo',
        };
    }

    /** Valor do plano anual: paga 10 meses, leva 12. */
    public static function yearlyPriceFor(array $moduleKeys): float
    {
        return round(static::priceFor($moduleKeys) * (int) config('modules.yearly_months_charged', 10), 2);
    }

    public function monthlyPrice(): float
    {
        return static::priceFor($this->modules->pluck('module_key')->all());
    }

    public function yearlyPrice(): float
    {
        return static::yearlyPriceFor($this->modules->pluck('module_key')->all());
    }

    public function planName(): string
    {
        return static::planNameFor($this->modules->pluck('module_key')->all());
    }

    public function isOnSimplePlan(): bool
    {
        return $this->modules->isEmpty();
    }

    /**
     * Build an absolute URL to a named portal/admin route on this tenant's
     * own host. Needed because routes/portal.php isn't bound via
     * Route::domain() (tenant hosts are dynamic), so route() has no way to
     * know which host to use outside of an actual request -- this mirrors
     * the inverse of what ResolveTenant does when reading the Host header.
     */
    public function publicUrl(string $routeName, mixed $params = []): string
    {
        $host = $this->custom_domain_verified_at && $this->custom_domain
            ? $this->custom_domain
            : $this->subdomain.'.'.config('ardesk.base_domain');

        return 'https://'.$host.route($routeName, $params, absolute: false);
    }

    /** Shareable "Indique e Ganhe" link -- lands on Signup with the code pre-filled. */
    public function referralLink(): string
    {
        return 'https://'.config('ardesk.base_domain').'/criar-conta?ref='.$this->referral_code;
    }

    /**
     * Fires once, the first time a referred tenant is confirmed as a paying
     * customer (see PlatformAsaasWebhookController) -- both sides get a
     * free month stacked on top of whatever access they already have.
     * referral_reward_granted_at makes this a one-time bonus per referral,
     * not something re-triggered by every later renewal payment.
     */
    public function grantReferralRewardIfEligible(): void
    {
        if (! $this->referred_by_tenant_id || $this->referral_reward_granted_at) {
            return;
        }

        $referrer = $this->referredBy;

        if (! $referrer) {
            return;
        }

        $this->update([
            'subscription_active_until' => now()->max($this->subscription_active_until ?? now())->addDays(30),
            'referral_reward_granted_at' => now(),
        ]);

        $referrer->update([
            'subscription_active_until' => now()->max($referrer->subscription_active_until ?? now())->addDays(30),
        ]);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    /** WhatsApp da loja no formato de leitura: "(48) 99999-9999". */
    public function whatsappDisplay(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->whatsapp_sender_number);

        if (strlen($digits) >= 12 && str_starts_with($digits, '55')) {
            $digits = substr($digits, 2);
        }

        return match (strlen($digits)) {
            11 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7)),
            10 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6)),
            0 => null,
            default => $this->whatsapp_sender_number,
        };
    }

    /** Foto de capa do Hub repaginado (só aparece com o Léo ligado). */
    public function hubCoverUrl(): ?string
    {
        return $this->hub_cover_path ? Storage::disk('public')->url($this->hub_cover_path) : null;
    }

    /** Null hub_tagline means "use the default" -- same convention as the WhatsApp message templates below. */
    public function hubTagline(): string
    {
        return $this->hub_tagline ?: 'Como podemos te ajudar hoje?';
    }

    /**
     * Guards against a stale toggle: if the lojista ligou "Instagram como
     * nome principal" and depois apagou o handle, o Hub volta sozinho a
     * mostrar o nome da loja em vez de um "@" vazio.
     */
    public function usesInstagramAsPrimaryName(): bool
    {
        return $this->instagram_as_primary_name && filled($this->instagram_handle);
    }

    /** Só some o nome da loja de vez quando o @ já é o principal -- nunca some sozinho. */
    public function hidesStoreNameForInstagram(): bool
    {
        return $this->usesInstagramAsPrimaryName() && $this->instagram_hide_store_name;
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function mapsEmbedUrl(): ?string
    {
        return $this->hasCoordinates()
            ? "https://www.google.com/maps?q={$this->latitude},{$this->longitude}&z=16&output=embed"
            : null;
    }

    public function mapsUrl(): ?string
    {
        return $this->hasCoordinates()
            ? "https://www.google.com/maps/search/?api=1&query={$this->latitude},{$this->longitude}"
            : null;
    }

    public function wazeUrl(): ?string
    {
        return $this->hasCoordinates()
            ? "https://waze.com/ul?ll={$this->latitude},{$this->longitude}&navigate=yes"
            : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Mensagens automáticas no WhatsApp
    |--------------------------------------------------------------------------
    | Todas soam como conversa: "{saudacao}" vira Bom dia/Boa tarde/Boa noite
    | conforme a hora no Brasil, "{nome}" é o primeiro nome do cliente e o Léo
    | se apresenta em nome da "{empresa}". O lojista pode personalizar; se o
    | texto salvo for o padrão ANTIGO (de quando ninguém tinha mexido), vale o
    | padrão novo.
    */

    private const VOICE_OPENING = '{saudacao}, {nome}! Tudo bem? Aqui é o Léo, assistente virtual da {empresa}.';

    /** Padrões antigos, pra reconhecer "não personalizado" mesmo depois de salvo na tela. */
    private const LEGACY_DEFAULTS = [
        'Olá, {nome}! Seu agendamento foi confirmado: {servico} com {profissional}, dia {data} às {hora}. Até lá!',
        'Olá, {nome}! Desculpa, tivemos um imprevisto e precisamos remarcar seu horário de {servico}. Ficou pro dia {data} às {hora}, pode ser? Confirma esse dia e horário pra gente? Se esse horário não for bom pra você, é só acessar {link} e escolher outro que funcione melhor. Desculpa o transtorno, e obrigado por ser nosso cliente!',
        'Olá, {nome}! Sua cobrança de R$ {valor} {quando} ({vencimento}). Pague por aqui: {link}',
        'Olá, {nome}! Geramos {quantidade} cobrança(s) referente a: {descricao}. Valor: R$ {valor}, vencimento em {vencimento}. A partir de agora, sempre que sair uma cobrança nova, é só entrar na sua área do cliente pra ver o boleto/PIX e pagar por lá: {link}',
    ];

    /** Escolhe o texto (personalizado ou padrão) e troca os campos. */
    private function renderVoiceTemplate(?string $custom, string $default, array $values): string
    {
        $template = trim((string) $custom);
        if ($template === '' || in_array($template, self::LEGACY_DEFAULTS, true)) {
            $template = $default;
        }

        $map = [
            '{saudacao}' => \App\Support\WhatsAppVoice::greeting(),
            '{empresa}' => $this->name,
            '{nome}' => \App\Support\WhatsAppVoice::firstName((string) ($values['nome'] ?? '')),
        ];
        foreach ($values as $key => $value) {
            if ($key !== 'nome') {
                $map['{'.$key.'}'] = (string) $value;
            }
        }

        return strtr($template, $map);
    }

    /** Tokens the lojista can use in appointment_confirmation_message -- shown as help text next to the editor. */
    public static function appointmentConfirmationPlaceholders(): array
    {
        return ['{saudacao}', '{nome}', '{empresa}', '{servico}', '{profissional}', '{data}', '{hora}'];
    }

    public static function defaultAppointmentConfirmationMessage(): string
    {
        return self::VOICE_OPENING."\n\n"
            .'Seu horário está confirmado: *{servico}* com {profissional}, dia *{data} às {hora}*.'."\n\n"
            .'Se precisar remarcar, é só responder esta mensagem. Até lá!';
    }

    /**
     * @param  array{nome: string, servico: string, profissional: string, data: string, hora: string}  $values
     */
    public function renderAppointmentConfirmationMessage(array $values): string
    {
        return $this->renderVoiceTemplate($this->appointment_confirmation_message, self::defaultAppointmentConfirmationMessage(), $values);
    }

    /** Lembrete na véspera, com link pra confirmar presença ou remarcar. */
    public static function defaultAppointmentReminderMessage(): string
    {
        return self::VOICE_OPENING."\n\n"
            .'Passando pra lembrar do seu horário *amanhã*: *{servico}* com {profissional}, *{data} às {hora}*.'."\n\n"
            .'Consegue confirmar? É só tocar aqui: {link}'."\n\n"
            .'Se precisar remarcar, pelo mesmo link você escolhe outro horário.';
    }

    /** @param  array{nome: string, servico: string, profissional: string, data: string, hora: string, link: string}  $values */
    public function renderAppointmentReminderMessage(array $values): string
    {
        return $this->renderVoiceTemplate(null, self::defaultAppointmentReminderMessage(), $values);
    }

    /** Tokens the lojista can use in appointment_reschedule_message. */
    public static function appointmentReschedulePlaceholders(): array
    {
        return ['{saudacao}', '{nome}', '{empresa}', '{servico}', '{data}', '{hora}', '{link}'];
    }

    public static function defaultAppointmentRescheduleMessage(): string
    {
        return self::VOICE_OPENING."\n\n"
            .'Tivemos um imprevisto e precisamos remarcar seu horário de *{servico}*. Ficou pro dia *{data} às {hora}*, pode ser?'."\n\n"
            .'Se não der pra você, é só escolher outro horário por aqui: {link}'."\n\n"
            .'Desculpa o transtorno, e obrigado pela compreensão!';
    }

    /**
     * @param  array{nome: string, servico: string, data: string, hora: string, link: string}  $values
     */
    public function renderAppointmentRescheduleMessage(array $values): string
    {
        return $this->renderVoiceTemplate($this->appointment_reschedule_message, self::defaultAppointmentRescheduleMessage(), $values);
    }

    /** Tokens the lojista can use in invoice_reminder_message. */
    public static function invoiceReminderPlaceholders(): array
    {
        return ['{saudacao}', '{nome}', '{empresa}', '{valor}', '{quando}', '{vencimento}', '{descricao}', '{link}'];
    }

    /** Lembrete antes do vencimento e no dia ({quando} = "vence em 5 dias, no dia 20/11" / "vence *hoje*"). */
    public static function defaultInvoiceReminderMessage(): string
    {
        return self::VOICE_OPENING."\n\n"
            .'Passando pra lembrar que sua cobrança de *R$ {valor}*{descricao} {quando}.'."\n\n"
            .'Pra pagar por PIX ou boleto é só acessar: {link}'."\n\n"
            .'Se já pagou, pode desconsiderar esta mensagem.';
    }

    /**
     * @param  array{nome: string, valor: string, quando: string, vencimento: string, link: string, descricao?: string}  $values
     */
    public function renderInvoiceReminderMessage(array $values): string
    {
        $values['descricao'] = filled($values['descricao'] ?? null) ? ' ('.$values['descricao'].')' : '';

        return $this->renderVoiceTemplate($this->invoice_reminder_message, self::defaultInvoiceReminderMessage(), $values);
    }

    /** Cobrança vencida e não paga -- esse é o "estou entrando em contato pra cobrar". */
    public static function defaultInvoiceOverdueMessage(): string
    {
        return self::VOICE_OPENING."\n\n"
            .'Estou entrando em contato porque a sua cobrança de *R$ {valor}*{descricao}, que venceu em *{vencimento}*, ainda está em aberto.'."\n\n"
            .'Pra regularizar é só pagar por PIX ou boleto por aqui: {link}'."\n\n"
            .'Se já pagou, pode desconsiderar. Se precisar de ajuda ou de outra data, é só responder esta mensagem.';
    }

    /**
     * @param  array{nome: string, valor: string, vencimento: string, link: string, descricao?: string}  $values
     */
    public function renderInvoiceOverdueMessage(array $values): string
    {
        $values['descricao'] = filled($values['descricao'] ?? null) ? ' ('.$values['descricao'].')' : '';

        return $this->renderVoiceTemplate(null, self::defaultInvoiceOverdueMessage(), $values);
    }

    /** Tokens the lojista can use in invoice_generated_message. */
    public static function invoiceGeneratedPlaceholders(): array
    {
        return ['{saudacao}', '{nome}', '{empresa}', '{resumo}', '{quantidade}', '{descricao}', '{valor}', '{vencimento}', '{link}'];
    }

    /**
     * Enviada uma vez por lote assim que o lojista gera cobrança(s): é a
     * primeira notícia que o cliente tem de que a cobrança existe.
     * {resumo} já vem pronto pra 1 cobrança ou pra várias parcelas.
     */
    public static function defaultInvoiceGeneratedMessage(): string
    {
        return self::VOICE_OPENING."\n\n"
            .'Passando pra avisar que {resumo}'."\n\n"
            .'Você pode pagar por PIX ou boleto pela sua área do cliente: {link}'."\n"
            .'Sempre que sair uma cobrança nova, ela aparece lá.'."\n\n"
            .'Qualquer dúvida, é só responder esta mensagem.';
    }

    /**
     * @param  array{nome: string, quantidade: int, descricao: string, valor: string, vencimento: string, link: string}  $values
     */
    public function renderInvoiceGeneratedMessage(array $values): string
    {
        $qty = (int) $values['quantidade'];
        $what = filled($values['descricao'] ?? null) ? ' referente a *'.$values['descricao'].'*' : '';
        $values['resumo'] = $qty > 1
            ? "foram geradas {$qty} cobranças no seu nome{$what}, de *R\$ {$values['valor']}* cada. A primeira vence em *{$values['vencimento']}*."
            : "foi gerada uma cobrança no seu nome{$what}, no valor de *R\$ {$values['valor']}*, com vencimento em *{$values['vencimento']}*.";

        return $this->renderVoiceTemplate($this->invoice_generated_message, self::defaultInvoiceGeneratedMessage(), $values);
    }

    /** Tokens do comprovante de pagamento ({comprovante} vira o link, ou some se não houver). */
    public static function paymentReceiptPlaceholders(): array
    {
        return ['{saudacao}', '{nome}', '{empresa}', '{valor}', '{descricao}', '{data}', '{comprovante}'];
    }

    /** Mandada quando a cobrança é paga: confirma o recebimento e manda o comprovante. */
    public static function defaultPaymentReceiptMessage(): string
    {
        return self::VOICE_OPENING."\n\n"
            .'Recebemos seu pagamento de *R$ {valor}*{descricao} em {data}. Muito obrigado!'
            .'{comprovante}';
    }

    /**
     * @param  array{nome: string, valor: string, data: string, descricao?: string, comprovante?: ?string}  $values
     */
    public function renderPaymentReceiptMessage(array $values): string
    {
        $values['descricao'] = filled($values['descricao'] ?? null) ? ' ('.$values['descricao'].')' : '';
        $values['comprovante'] = filled($values['comprovante'] ?? null) ? "\n\nSeu comprovante: ".$values['comprovante'] : '';

        return $this->renderVoiceTemplate($this->payment_receipt_message, self::defaultPaymentReceiptMessage(), $values);
    }
}
