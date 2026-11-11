<?php

namespace Tests\Feature;

use App\Enums\LeaseStatus;
use App\Mail\InvoiceIssuedMail;
use App\Models\Invoice;
use App\Models\Kost;
use App\Models\Lease;
use App\Models\PersonalService;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MonthlyInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        return User::factory()->create(['role' => 'manager']);
    }

    private function residentUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['role' => 'resident'], $attributes));
    }

    private function kost(?User $manager = null, array $attributes = []): Kost
    {
        $kost = Kost::create(array_merge([
            'name' => 'Kos Melati',
            'slug' => 'kos-melati-'.uniqid(),
            'address' => 'Jl. Melati 1',
            'gender_policy' => 'mixed',
            'is_public' => true,
            'bank_name' => 'BRI',
            'bank_account_name' => 'Siti Pemilik',
            'bank_account_number' => '1234567890',
        ], $attributes));

        if ($manager) {
            $kost->managers()->attach($manager);
        }

        return $kost;
    }

    private function room(Kost $kost, array $attributes = []): Room
    {
        return Room::create(array_merge([
            'kost_id' => $kost->id,
            'code' => 'A1-'.(Room::query()->where('kost_id', $kost->id)->count() + 1),
            'price_monthly' => 750000,
            'status' => 'available',
        ], $attributes));
    }

    private function resident(Kost $kost, ?User $user = null): Resident
    {
        return Resident::create([
            'kost_id' => $kost->id,
            'user_id' => $user?->id,
            'full_name' => $user?->name ?? 'Budi Santoso',
            'phone' => '08123456789',
            'email' => $user?->email ?? 'budi@example.test',
        ]);
    }

    private function lease(Kost $kost, Resident $resident, array $attributes = []): Lease
    {
        return Lease::create(array_merge([
            'kost_id' => $kost->id,
            'room_id' => $this->room($kost)->id,
            'resident_id' => $resident->id,
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->addMonthNoOverflow()->subDay(),
            'duration_months' => 2,
            'pay_mode' => 'monthly',
            'status' => LeaseStatus::Active,
        ], $attributes));
    }

    private function service(Kost $kost, array $attributes = []): PersonalService
    {
        return $kost->personalServices()->create(array_merge([
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'is_active' => true,
        ], $attributes));
    }

    private function subscribe(Resident $resident, PersonalService $service, ?Carbon $startMonth = null, ?Carbon $endMonth = null): void
    {
        $resident->subscriptions()->create([
            'kost_id' => $resident->kost_id,
            'personal_service_id' => $service->id,
            'start_month' => $startMonth ?? now()->startOfMonth(),
            'end_month' => $endMonth,
        ]);
    }

    private function nextPeriod(): Carbon
    {
        return now()->addMonthNoOverflow()->startOfMonth();
    }

    private function generate(?string $period = null): \Illuminate\Testing\PendingCommand
    {
        return $this->artisan('invoices:generate', $period ? ['period' => $period] : []);
    }

    public function test_command_bills_active_monthly_leases_and_sends_the_invoice_email(): void
    {
        Mail::fake();

        $kost = $this->kost();
        $user = $this->residentUser();
        $resident = $this->resident($kost, $user);
        $lease = $this->lease($kost, $resident);
        $this->subscribe($resident, $this->service($kost));

        $upfrontResident = $this->resident($kost, $this->residentUser(['email' => 'upfront@example.test']));
        $this->lease($kost, $upfrontResident, [
            'pay_mode' => 'upfront',
            'status' => LeaseStatus::Active,
        ]);

        $endedResident = $this->resident($kost, $this->residentUser(['email' => 'ended@example.test']));
        $this->lease($kost, $endedResident, ['status' => LeaseStatus::Ended]);

        $pendingResident = $this->resident($kost, $this->residentUser(['email' => 'pending@example.test']));
        $this->lease($kost, $pendingResident, ['status' => LeaseStatus::Pending]);

        $period = $this->nextPeriod();

        $this->generate($period->format('Y-m'))->assertSuccessful();

        $invoice = Invoice::query()
            ->where('resident_id', $resident->id)
            ->where('period', $period->format('Y-m'))
            ->firstOrFail();

        $this->assertSame($lease->id, $invoice->lease_id);
        $this->assertSame(800000, $invoice->total());
        $this->assertSame(1, $invoice->items()->where('kind', 'room')->count());
        $this->assertSame(1, $invoice->items()->where('kind', 'service')->count());

        $roomItem = $invoice->items()->where('kind', 'room')->firstOrFail();
        $this->assertSame('Kamar A1-1', $roomItem->description);
        $this->assertSame(750000, (int) $roomItem->amount);

        $this->assertSame(0, Invoice::query()->where('resident_id', $upfrontResident->id)->count());
        $this->assertSame(0, Invoice::query()->where('resident_id', $endedResident->id)->count());
        $this->assertSame(0, Invoice::query()->where('resident_id', $pendingResident->id)->count());

        Mail::assertSent(InvoiceIssuedMail::class, function (InvoiceIssuedMail $mail) use ($user, $period) {
            return $mail->hasTo($user->email)
                && str_contains($mail->render(), $period->format('Y-m'))
                && str_contains($mail->render(), 'Rp800.000');
        });
        Mail::assertSent(InvoiceIssuedMail::class, 1);
    }

    public function test_only_services_active_in_the_billed_period_are_included(): void
    {
        Mail::fake();

        $kost = $this->kost();
        $resident = $this->resident($kost);
        $this->lease($kost, $resident);

        $period = $this->nextPeriod();
        $periodStart = $period->copy()->startOfMonth();

        $this->subscribe($resident, $this->service($kost, ['name' => 'WiFi']));
        $this->subscribe(
            $resident,
            $this->service($kost, ['name' => 'Listrik']),
            now()->startOfMonth(),
            $periodStart->copy(),
        );
        $this->subscribe(
            $resident,
            $this->service($kost, ['name' => 'Laundry', 'price_monthly' => 75000]),
            $periodStart->copy(),
        );

        $this->generate($period->format('Y-m'))->assertSuccessful();

        $invoice = Invoice::query()->where('resident_id', $resident->id)->firstOrFail();
        $services = $invoice->items()->where('kind', 'service')->get();

        $this->assertSame(2, $services->count());
        $this->assertTrue($services->contains(fn ($item) => str_contains($item->description, 'WiFi')));
        $this->assertTrue($services->contains(fn ($item) => str_contains($item->description, 'Laundry')));
        $this->assertFalse($services->contains(fn ($item) => str_contains($item->description, 'Listrik')));
        $this->assertSame(875000, $invoice->total());
    }

    public function test_resident_with_services_but_no_room_lease_gets_a_service_only_invoice(): void
    {
        Mail::fake();

        $kost = $this->kost();
        $withService = $this->resident($kost);
        $this->subscribe($withService, $this->service($kost));

        $withoutAnything = $this->resident($kost, $this->residentUser(['email' => 'nothing@example.test']));

        $this->generate($this->nextPeriod()->format('Y-m'))->assertSuccessful();

        $invoice = Invoice::query()->where('resident_id', $withService->id)->firstOrFail();

        $this->assertNull($invoice->lease_id);
        $this->assertSame(1, $invoice->items()->count());
        $this->assertSame(50000, $invoice->total());
        $this->assertSame(0, Invoice::query()->where('resident_id', $withoutAnything->id)->count());

        Mail::assertSent(InvoiceIssuedMail::class, 1);
    }

    public function test_running_the_command_twice_does_not_duplicate_invoices_items_or_emails(): void
    {
        Mail::fake();

        $kost = $this->kost();
        $resident = $this->resident($kost);
        $this->lease($kost, $resident);
        $this->subscribe($resident, $this->service($kost));

        $period = $this->nextPeriod()->format('Y-m');

        $this->generate($period)->assertSuccessful();
        $this->generate($period)->assertSuccessful();

        $this->assertSame(1, Invoice::query()->where('period', $period)->count());

        $invoice = Invoice::query()->where('period', $period)->firstOrFail();
        $this->assertSame(2, $invoice->items()->count());
        $this->assertSame(800000, $invoice->total());

        Mail::assertSent(InvoiceIssuedMail::class, 1);
    }

    public function test_command_defaults_to_the_next_period(): void
    {
        Mail::fake();

        $kost = $this->kost();
        $resident = $this->resident($kost);
        $this->lease($kost, $resident);

        $this->generate()->assertSuccessful();

        $period = $this->nextPeriod()->format('Y-m');

        $this->assertSame(1, Invoice::query()->where('period', $period)->count());
        $this->assertSame(0, Invoice::query()->where('period', now()->format('Y-m'))->count());
    }

    public function test_command_rejects_an_invalid_period(): void
    {
        $this->generate('2026-13')->assertFailed();

        $this->assertSame(0, Invoice::count());
    }
}
