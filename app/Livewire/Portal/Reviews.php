<?php

namespace App\Livewire\Portal;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Review;
use App\Support\HubTheme;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Avalie e ganhe" no Hub: convite + janela de avaliação (estrelas,
 * comentário, nome, WhatsApp) + cupom na hora + vitrine das avaliações
 * publicadas. ?avaliar=1 na URL abre a janela direto (link que o lojista
 * manda pros clientes, e o botão do Léo).
 */
class Reviews extends Component
{
    public bool $open = false;

    /** Recuo lateral: o Hub com o Léo usa px-7; o clássico já tem o próprio. */
    #[Locked]
    public string $pad = 'px-7';

    #[Locked]
    public string $step = 'form'; // form | done

    public int $rating = 0;

    public string $comment = '';

    public string $name = '';

    public string $phone = '';

    #[Locked]
    public ?int $reviewId = null;

    #[Locked]
    public string $source = 'hub';

    public function mount(): void
    {
        if (request()->boolean('avaliar') && TenantContext::current()->reviews_enabled) {
            $this->open = true;
            $this->source = request()->query('de') === 'chat' ? 'chat' : 'link';
        }

        if ($customer = Auth::guard('portal')->user()) {
            $this->name = (string) $customer->name;
            $this->phone = (string) $customer->phone;
        }
    }

    public function start(int $stars = 0): void
    {
        $this->open = true;
        if ($stars >= 1 && $stars <= 5 && $this->step === 'form') {
            $this->rating = $stars;
        }
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function submit(): void
    {
        $tenant = TenantContext::current();
        abort_unless($tenant->reviews_enabled, 404);

        $this->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'phone' => ['required', 'string', 'max:20'],
            'comment' => [$this->rating > 0 && $this->rating <= 3 ? 'required' : 'nullable', 'string', 'max:600'],
        ], [
            'rating.between' => 'Escolha de 1 a 5 estrelas.',
            'rating.required' => 'Escolha de 1 a 5 estrelas.',
            'name.required' => 'Seu nome, por favor.',
            'phone.required' => 'Seu WhatsApp, pra gente te mandar o cupom.',
            'comment.required' => 'Conta pra gente o que podemos melhorar.',
        ]);

        $digits = preg_replace('/\D/', '', $this->phone);
        if (strlen($digits) < 10 || strlen($digits) > 13) {
            $this->addError('phone', 'Confere o WhatsApp com DDD.');

            return;
        }

        $key = "review:{$tenant->id}:".request()->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('rating', 'Muitas avaliações daqui agora. Tenta de novo mais tarde.');

            return;
        }

        // Uma avaliação por WhatsApp a cada 90 dias (evita cupom em série).
        if (Review::query()->where('phone', $digits)->where('created_at', '>=', now()->subDays(90))->exists()) {
            $this->addError('phone', 'Esse WhatsApp já avaliou a loja recentemente. Obrigado!');

            return;
        }

        RateLimiter::hit($key, 3600);

        $reward = trim((string) $tenant->review_reward);
        $review = Review::query()->create([
            'customer_id' => Auth::guard('portal')->id(),
            'name' => trim(strip_tags($this->name)),
            'phone' => $digits,
            'rating' => $this->rating,
            'comment' => trim(strip_tags($this->comment)) ?: null,
            'status' => $tenant->reviews_auto_publish ? 'approved' : 'pending',
            'source' => $this->source,
            'coupon_code' => $reward !== '' ? Review::newCouponCode() : null,
            'coupon_expires_at' => $reward !== '' ? now()->addDays(max(1, (int) $tenant->review_reward_days))->endOfDay() : null,
        ]);

        // Cupom também no WhatsApp do cliente (se a loja tem WhatsApp conectado).
        if ($review->coupon_code && $tenant->whatsapp_sender_number) {
            SendWhatsAppMessage::dispatch($tenant, $digits,
                \App\Support\WhatsAppVoice::opening($tenant, $review->name)."\n\nObrigado por avaliar a gente!\n\n"
                ."Seu presente: *{$reward}*\nCupom: *{$review->coupon_code}*\n"
                .'Válido até '.$review->coupon_expires_at->format('d/m/Y').'. É só mostrar esse código na próxima compra.');
        }

        \App\Models\AdminNotification::notify('review',
            'Avaliação nova: '.str_repeat('★', $review->rating).' de '.$review->publicName(),
            $review->comment ? mb_strimwidth($review->comment, 0, 120, '...') : null,
            route('admin.reviews.index', [], false));

        $this->reviewId = $review->id;
        $this->step = 'done';
    }

    public function render()
    {
        $tenant = TenantContext::current();
        $approved = $tenant->reviews_enabled ? Review::query()->approved() : null;

        return view('livewire.portal.reviews', [
            'tenant' => $tenant,
            'theme' => HubTheme::current(),
            'enabled' => (bool) $tenant->reviews_enabled,
            'reward' => trim((string) $tenant->review_reward),
            'average' => $approved ? round((float) (clone $approved)->avg('rating'), 1) : 0,
            'count' => $approved ? (clone $approved)->count() : 0,
            'reviews' => $approved ? (clone $approved)->whereNotNull('comment')->latest()->limit(12)->get() : collect(),
            'done' => $this->reviewId ? Review::query()->find($this->reviewId) : null,
        ]);
    }
}
