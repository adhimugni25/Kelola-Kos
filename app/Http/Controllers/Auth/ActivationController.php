<?php

namespace App\Http\Controllers\Auth;

use App\Enums\PlanOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\AccountActivation;
use App\Models\PlanOrder;
use App\Services\AccountActivationService;
use App\Services\KostSubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ActivationController extends Controller
{
    public function edit(string $token, AccountActivationService $activations): View
    {
        $activation = $activations->find($token);

        abort_unless($activation !== null && $activation->isUsable(), 404);

        return view('auth.activate', [
            'token' => $token,
            'email' => $activation->user->email,
        ]);
    }

    public function update(
        Request $request,
        string $token,
        AccountActivationService $activations,
        KostSubscriptionService $subscriptions,
    ): RedirectResponse {
        $activation = $activations->find($token);

        abort_unless($activation !== null && $activation->isUsable(), 404);

        $data = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        DB::transaction(function () use ($activation, $data, $activations, $subscriptions): void {
            $locked = AccountActivation::query()
                ->whereKey($activation->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($locked->isUsable(), 404);

            $activations->consume($locked, $data['password']);

            $order = PlanOrder::query()
                ->where('user_id', $locked->user_id)
                ->where('status', PlanOrderStatus::Approved->value)
                ->whereDoesntHave('subscription')
                ->latest('reviewed_at')
                ->first();

            if ($order !== null) {
                $subscriptions->startForOrder($order);
            }
        });

        return redirect()
            ->route('login')
            ->with('status', 'Akun aktif. Silakan masuk dengan sandi baru.');
    }
}
