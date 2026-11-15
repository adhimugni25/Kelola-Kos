<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Kost;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class KostReport
{
    /**
     * @return array{total: int, occupied: int, available: int, booked: int, rate: int}
     */
    public function occupancy(Kost $kost): array
    {
        $counts = $kost->rooms()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $total = (int) $counts->sum();
        $occupied = (int) ($counts['occupied'] ?? 0);

        return [
            'total' => $total,
            'occupied' => $occupied,
            'available' => (int) ($counts['available'] ?? 0),
            'booked' => (int) ($counts['booked'] ?? 0),
            'rate' => $total > 0 ? (int) round(($occupied / $total) * 100) : 0,
        ];
    }

    /**
     * @return Collection<int, Invoice>
     */
    public function invoices(Kost $kost, string $period, string $search = ''): Collection
    {
        return $this->invoiceQuery($kost, $period, $search)->get();
    }

    public function invoiceQuery(Kost $kost, string $period, string $search = ''): HasMany
    {
        return $kost->invoices()
            ->where('period', $period)
            ->when($search !== '', fn ($query) => $query->whereHas('resident', fn ($resident) => $resident->where('full_name', 'like', "%{$search}%")))
            ->with(['resident', 'items'])
            ->orderBy('id');
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @return array<string, array{label: string, count: int, total: int}>
     */
    public function summary(Collection $invoices): array
    {
        $summary = [];

        foreach (InvoiceStatus::cases() as $status) {
            $filtered = $invoices->filter(fn (Invoice $invoice) => $invoice->status === $status);

            $summary[$status->value] = [
                'label' => $status->label(),
                'count' => $filtered->count(),
                'total' => (int) $filtered->sum(fn (Invoice $invoice) => $invoice->total()),
            ];
        }

        return $summary;
    }
}
