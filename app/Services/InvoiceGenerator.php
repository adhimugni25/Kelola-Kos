<?php

namespace App\Services;

use App\Enums\InvoiceItemKind;
use App\Enums\InvoiceStatus;
use App\Enums\PayMode;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Resident;
use App\Models\ServiceSubscription;
use Carbon\CarbonInterface;

class InvoiceGenerator
{
    /**
     * Tagihan pertama sebuah sewa: kamar (satu bulan atau seluruh durasi) plus
     * layanan pribadi yang aktif pada periode itu.
     */
    public function createForLease(
        Lease $lease,
        ?CarbonInterface $periodStart = null,
        ?CarbonInterface $dueDate = null,
    ): Invoice {
        $periodStart = ($periodStart ?? $lease->start_date)->copy()->startOfMonth();

        $invoice = Invoice::firstOrCreate(
            [
                'resident_id' => $lease->resident_id,
                'period' => $periodStart->format('Y-m'),
            ],
            [
                'kost_id' => $lease->kost_id,
                'lease_id' => $lease->id,
                'status' => InvoiceStatus::Unpaid,
                'due_date' => ($dueDate ?? now()->addDays(7))->toDateString(),
            ],
        );

        $room = $lease->room()->firstOrFail();

        if (! $invoice->items()->where('kind', InvoiceItemKind::Room->value)->exists()) {
            $months = $lease->pay_mode === PayMode::Upfront
                ? max(1, $lease->duration_months)
                : 1;

            $description = 'Kamar '.$room->code;

            if ($months > 1) {
                $description .= " · {$months} bulan";
            }

            $invoice->items()->create([
                'kind' => InvoiceItemKind::Room,
                'description' => $description,
                'lease_id' => $lease->id,
                'amount' => $room->price_monthly * $months,
            ]);
        }

        $this->addServiceItems($invoice, $periodStart);

        return $invoice->fresh(['items']);
    }

    /**
     * Tagihan layanan saja, tanpa baris kamar dan tanpa sewa.
     */
    public function createServiceOnly(
        Resident $resident,
        CarbonInterface $periodStart,
        ?CarbonInterface $dueDate = null,
    ): Invoice {
        $periodStart = $periodStart->copy()->startOfMonth();

        $invoice = Invoice::firstOrCreate(
            [
                'resident_id' => $resident->id,
                'period' => $periodStart->format('Y-m'),
            ],
            [
                'kost_id' => $resident->kost_id,
                'lease_id' => null,
                'status' => InvoiceStatus::Unpaid,
                'due_date' => ($dueDate ?? now()->addDays(7))->toDateString(),
            ],
        );

        $this->addServiceItems($invoice, $periodStart);

        return $invoice->fresh(['items']);
    }

    private function addServiceItems(Invoice $invoice, CarbonInterface $periodStart): void
    {
        $subscriptions = ServiceSubscription::query()
            ->where('resident_id', $invoice->resident_id)
            ->whereDate('start_month', '<=', $periodStart->toDateString())
            ->where(function ($query) use ($periodStart): void {
                $query->whereNull('end_month')
                    ->orWhereDate('end_month', '>', $periodStart->toDateString());
            })
            ->with('service')
            ->get();

        foreach ($subscriptions as $subscription) {
            $invoice->items()->firstOrCreate(
                ['service_subscription_id' => $subscription->id],
                [
                    'kind' => InvoiceItemKind::Service,
                    'description' => $subscription->service->name.' '.$periodStart->translatedFormat('M Y'),
                    'amount' => $subscription->service->price_monthly,
                ],
            );
        }
    }
}
