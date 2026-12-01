<?php

namespace App\Livewire\Admin\Reviews;

use App\Models\Review;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * "Avalie e ganhe" no painel: liga/desliga, define o presente, aprova ou
 * esconde avaliações e dá baixa nos cupons quando o cliente usa.
 */
#[Layout('layouts.admin')]
#[Title('Avaliações')]
class Index extends Component
{
    public bool $enabled = false;

    public string $reward = '';

    public int $rewardDays = 30;

    public bool $autoPublish = true;

    #[Url(as: 'ver')]
    public string $filter = 'todas';

    public string $couponSearch = '';

    public function mount(): void
    {
        $tenant = TenantContext::current();
        $this->enabled = (bool) $tenant->reviews_enabled;
        $this->reward = (string) $tenant->review_reward;
        $this->rewardDays = (int) ($tenant->review_reward_days ?: 30);
        $this->autoPublish = (bool) $tenant->reviews_auto_publish;
    }

    public function saveSettings(): void
    {
        $this->validate([
            'reward' => ['nullable', 'string', 'max:80'],
            'rewardDays' => ['required', 'integer', 'between:1,365'],
        ], ['reward.max' => 'Até 80 caracteres.']);

        TenantContext::current()->update([
            'reviews_enabled' => $this->enabled,
            'review_reward' => trim($this->reward) ?: null,
            'review_reward_days' => $this->rewardDays,
            'reviews_auto_publish' => $this->autoPublish,
        ]);

        $this->dispatch('saved');
    }

    public function updatedEnabled(): void
    {
        TenantContext::current()->update(['reviews_enabled' => $this->enabled]);
        $this->dispatch('saved');
    }

    public function setStatus(int $id, string $status): void
    {
        if (in_array($status, ['approved', 'hidden'], true)) {
            Review::query()->whereKey($id)->update(['status' => $status]);
        }
    }

    public function delete(int $id): void
    {
        Review::query()->whereKey($id)->delete();
    }

    public function markCouponUsed(int $id): void
    {
        Review::query()->whereKey($id)->whereNotNull('coupon_code')->whereNull('coupon_used_at')->update(['coupon_used_at' => now()]);
        $this->dispatch('saved');
    }

    public function undoCouponUsed(int $id): void
    {
        Review::query()->whereKey($id)->update(['coupon_used_at' => null]);
    }

    public function render()
    {
        $tenant = TenantContext::current();
        $all = Review::query();
        $code = strtoupper(trim($this->couponSearch));
        if ($code !== '' && ! str_starts_with($code, 'VALEU-') && strlen($code) === 4) {
            $code = 'VALEU-'.$code;
        }

        return view('livewire.admin.reviews.index', [
            'tenant' => $tenant,
            'stats' => [
                'average' => round((float) (clone $all)->where('status', '!=', 'hidden')->avg('rating'), 1),
                'total' => (clone $all)->count(),
                'pending' => (clone $all)->where('status', 'pending')->count(),
                'couponsUsed' => (clone $all)->whereNotNull('coupon_used_at')->count(),
            ],
            'found' => $code !== '' ? Review::query()->where('coupon_code', $code)->first() : null,
            'reviews' => Review::query()
                ->when($this->filter === 'pendentes', fn ($q) => $q->where('status', 'pending'))
                ->when($this->filter === 'publicadas', fn ($q) => $q->where('status', 'approved'))
                ->when($this->filter === 'ocultas', fn ($q) => $q->where('status', 'hidden'))
                ->latest()->limit(100)->get(),
            'shareUrl' => $tenant->publicUrl('portal.hub').'?avaliar=1',
        ]);
    }
}
