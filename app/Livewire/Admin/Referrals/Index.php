<?php

namespace App\Livewire\Admin\Referrals;

use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public function render()
    {
        $tenant = TenantContext::current();

        $referrals = $tenant->referrals()->orderByDesc('created_at')->get();

        return view('livewire.admin.referrals.index', [
            'tenant' => $tenant,
            'referrals' => $referrals,
            'rewardedCount' => $referrals->whereNotNull('referral_reward_granted_at')->count(),
        ]);
    }
}
