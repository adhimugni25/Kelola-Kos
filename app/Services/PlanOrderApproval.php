<?php

namespace App\Services;

use App\Enums\PlanOrderStatus;
use App\Enums\UserRole;
use App\Models\Kost;
use App\Models\PlanOrder;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlanOrderApproval
{
    /**
     * @return array{order: PlanOrder, token: string, expires_at: CarbonInterface}|null
     */
    public function approve(PlanOrder $order, User $reviewer): ?array
    {
        try {
            return DB::transaction(function () use ($order, $reviewer): ?array {
                $locked = PlanOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === PlanOrderStatus::Approved) {
                    return null;
                }

                if ($locked->status !== PlanOrderStatus::Submitted) {
                    throw ValidationException::withMessages([
                        'order' => 'Pesanan belum memiliki bukti pembayaran.',
                    ]);
                }

                if (User::whereRaw('LOWER(email) = ?', [Str::lower($locked->email)])->exists()) {
                    throw ValidationException::withMessages([
                        'email' => 'Email ini sudah dipakai akun lain. Selesaikan manual.',
                    ]);
                }

                $user = User::create([
                    'name' => $locked->full_name,
                    'email' => $locked->email,
                    'password' => Str::random(40),
                    'role' => UserRole::Manager,
                ]);

                $kost = Kost::create([
                    'name' => $locked->kost_name,
                    'slug' => Kost::uniqueSlug($locked->kost_name),
                    'address' => $locked->kost_address,
                    'gender_policy' => 'mixed',
                    'is_public' => false,
                ]);

                $kost->managers()->attach($user);

                $locked->update([
                    'status' => PlanOrderStatus::Approved,
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                    'reject_reason' => null,
                    'user_id' => $user->id,
                    'kost_id' => $kost->id,
                ]);

                $token = app(AccountActivationService::class)->issue($user);

                return [
                    'order' => $locked->refresh(),
                    'token' => $token,
                    'expires_at' => now()->addDays((int) config('kelola.activation_expire_days')),
                ];
            });
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000'
                && str_contains(Str::lower($exception->getMessage()), 'email')) {
                throw ValidationException::withMessages([
                    'email' => 'Email ini sudah dipakai akun lain. Selesaikan manual.',
                ]);
            }

            throw $exception;
        }
    }

    public function reject(PlanOrder $order, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($order, $reviewer, $reason): void {
            $locked = PlanOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PlanOrderStatus::Submitted) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan ini sudah ditinjau.',
                ]);
            }

            $locked->update([
                'status' => PlanOrderStatus::Rejected,
                'reject_reason' => $reason,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
        });
    }

    /**
     * @return array{order: PlanOrder, token: string, expires_at: CarbonInterface}
     */
    public function resend(PlanOrder $order): array
    {
        abort_unless($order->status === PlanOrderStatus::Approved && $order->user_id !== null, 404);

        $user = $order->user()->firstOrFail();
        $token = app(AccountActivationService::class)->issue($user);

        return [
            'order' => $order,
            'token' => $token,
            'expires_at' => now()->addDays((int) config('kelola.activation_expire_days')),
        ];
    }
}
