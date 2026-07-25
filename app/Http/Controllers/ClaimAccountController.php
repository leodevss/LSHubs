<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Lets a freshly-signed-up admin land already logged in, even though signup
 * itself happens on the base domain (lshubs.com) while the new account
 * lives on its own subdomain -- two different hosts can't share a session
 * cookie, so Public\Signup can't just call Auth::login() and redirect. This
 * consumes a short-lived HMAC-signed link (built in Signup::save()) on the
 * tenant's own host instead, where logging in actually sticks.
 */
class ClaimAccountController extends Controller
{
    public function __invoke(Request $request, User $user)
    {
        $tenant = TenantContext::current();
        $expires = (int) $request->query('expires');
        $signature = (string) $request->query('signature');

        abort_unless($tenant && (int) $user->tenant_id === $tenant->id, 404);
        abort_if(now()->timestamp > $expires, 403, 'Link expirado, faça login normalmente.');

        $expected = hash_hmac('sha256', "{$tenant->id}|{$user->id}|{$expires}", config('app.key'));
        abort_unless(hash_equals($expected, $signature), 403);

        Auth::guard('admin')->login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }
}
