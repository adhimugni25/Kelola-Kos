<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\LeaseStatus;
use App\Mail\ReceiptPaidMail;
use App\Models\Invoice;
use App\Models\Kost;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\PaymentChannel;
use App\Models\PersonalService;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Services\InvoiceGenerator;
use App\Services\ReceiptMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class InvoicePaymentTest extends TestCase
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
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
        ], $attributes));
    }

    private function resident(Kost $kost, ?User $user = null): Resident
    {
        return Resident::create([
            'kost_id' => $kost->id,
            'user_id' => $user?->id,
            'full_name' => $user?->name ?? 'Budi',
            'phone' => '08123456789',
            'email' => $user?->email ?? 'budi@example.test',
        ]);
    }

    private function lease(Kost $kost, Resident $resident, array $attributes = []): Lease
    {
        $room = $this->room($kost);

        return Lease::create(array_merge([
            'kost_id' => $kost->id,
            'room_id' => $room->id,
            'resident_id' => $resident->id,
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->addMonths(1)->subDay(),
            'duration_months' => 1,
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

    private function subscribe(Resident $resident, PersonalService $service, ?string $startMonth = null): void
    {
        $resident->subscriptions()->create([
            'kost_id' => $resident->kost_id,
            'personal_service_id' => $service->id,
            'start_month' => $startMonth ?? now()->startOfMonth(),
        ]);
    }

    private function submittedPayment(Invoice $invoice, string $path = 'payment-proofs/1/bukti.jpg'): Payment
    {
        return $invoice->payments()->create([
            'kost_id' => $invoice->kost_id,
            'resident_id' => $invoice->resident_id,
            'method' => 'transfer',
            'proof_path' => $path,
            'status' => 'submitted',
        ]);
    }

    public function test_approving_first_invoice_activates_pending_lease_and_occupies_room(): void
    {
        Mail::fake();

        $manager = $this->manager();
        $kost = $this->kost($manager);
        $resident = $this->resident($kost);
        $lease = $this->lease($kost, $resident, ['status' => LeaseStatus::Pending]);
        $invoice = app(InvoiceGenerator::class)->createForLease($lease);
        $payment = $this->submittedPayment($invoice);

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/payments/{$payment->id}/approve")
            ->assertRedirect();

        $this->assertSame(LeaseStatus::Active, $lease->fresh()->status);
        $this->assertSame('occupied', $lease->room->fresh()->status->value);
    }

    public function test_booking_creates_first_monthly_invoice_and_redirects_to_it(): void
    {
        Storage::fake('local');

        $resident = $this->residentUser();
        $kost = $this->kost();
        $room = $this->room($kost);
        $service = $this->service($kost);
        $channel = PaymentChannel::create([
            'kost_id' => $kost->id,
            'type' => 'bank_transfer',
            'label' => 'BRI',
            'provider' => 'BRI',
            'account_name' => 'Pemilik Kos',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/identity", [
            'full_name' => $resident->name,
            'phone' => '08123456789',
            'email' => $resident->email,
        ])->assertRedirect("/resident/book/{$kost->id}/room");

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/room", ['room_id' => $room->id]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/services", ['services' => [$service->id]]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/period", [
            'duration_months' => 2,
            'pay_mode' => 'monthly',
        ]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/payment", [
            'payment_channel_id' => $channel->id,
        ]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/confirm");

        $invoice = Invoice::firstOrFail();

        $this->assertSame(now()->format('Y-m'), $invoice->period);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame(2, $invoice->items()->count());
        $this->assertSame(750000, (int) $invoice->items()->where('kind', 'room')->sum('amount'));
        $this->assertSame(50000, (int) $invoice->items()->where('kind', 'service')->sum('amount'));
        $this->assertSame(800000, $invoice->total());

        $this->actingAs($resident)
            ->get("/resident/invoices/{$invoice->id}")
            ->assertOk()
            ->assertSee('Kamar A1-1')
            ->assertSee('WiFi')
            ->assertSee('Rp800.000');
    }

    public function test_upfront_invoice_bills_the_full_duration(): void
    {
        $kost = $this->kost();
        $resident = $this->resident($kost);
        $lease = $this->lease($kost, $resident, [
            'duration_months' => 3,
            'pay_mode' => 'upfront',
            'end_date' => now()->addMonths(3)->subDay(),
        ]);
        $this->subscribe($resident, $this->service($kost));

        $invoice = app(InvoiceGenerator::class)->createForLease($lease);

        $roomItem = $invoice->items()->where('kind', 'room')->firstOrFail();

        $this->assertSame(2250000, (int) $roomItem->amount);
        $this->assertStringContainsString('3 bulan', $roomItem->description);
        $this->assertSame(2300000, $invoice->total());
    }

    public function test_invoice_is_unique_per_resident_and_period(): void
    {
        $kost = $this->kost();
        $resident = $this->resident($kost);
        $lease = $this->lease($kost, $resident);
        $this->subscribe($resident, $this->service($kost));

        $generator = app(InvoiceGenerator::class);

        $first = $generator->createForLease($lease);
        $second = $generator->createForLease($lease);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Invoice::count());
        $this->assertSame(2, $first->items()->count());
    }

    public function test_service_only_invoice_has_no_room_line_and_no_lease(): void
    {
        $kost = $this->kost();
        $resident = $this->resident($kost);
        $this->subscribe($resident, $this->service($kost));

        $invoice = app(InvoiceGenerator::class)->createServiceOnly($resident, now()->startOfMonth());

        $this->assertNull($invoice->lease_id);
        $this->assertSame(0, $invoice->items()->where('kind', 'room')->count());
        $this->assertSame(1, $invoice->items()->where('kind', 'service')->count());
        $this->assertSame(50000, $invoice->total());
    }

    public function test_resident_uploads_proof_and_invoice_waits_for_review(): void
    {
        Storage::fake('local');

        $user = $this->residentUser();
        $kost = $this->kost();
        $resident = $this->resident($kost, $user);
        $invoice = app(InvoiceGenerator::class)->createForLease($this->lease($kost, $resident));

        $this->actingAs($user)->post("/resident/invoices/{$invoice->id}/payments", [
            'method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect();

        $payment = $invoice->payments()->firstOrFail();

        $this->assertSame('submitted', $payment->status->value);
        $this->assertSame(InvoiceStatus::PendingReview, $invoice->fresh()->status);
        Storage::disk('local')->assertExists($payment->proof_path);

        $this->actingAs($user)
            ->get("/resident/payments/{$payment->id}/proof")
            ->assertOk();
    }

    public function test_manager_approves_payment_once_and_sends_receipt_email(): void
    {
        Mail::fake();

        $manager = $this->manager();
        $kost = $this->kost($manager);
        $user = $this->residentUser();
        $resident = $this->resident($kost, $user);
        $invoice = app(InvoiceGenerator::class)->createForLease($this->lease($kost, $resident));
        $payment = $this->submittedPayment($invoice);

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/payments")
            ->assertOk()
            ->assertSee($resident->full_name);

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/payments/{$payment->id}/approve")
            ->assertRedirect();

        $payment->refresh();
        $invoice->refresh();

        $this->assertSame('approved', $payment->status->value);
        $this->assertSame($manager->id, $payment->reviewed_by);
        $this->assertNotNull($payment->reviewed_at);
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);

        Mail::assertSent(ReceiptPaidMail::class, fn (ReceiptPaidMail $mail) => $mail->hasTo($user->email));

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/payments/{$payment->id}")
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Kirim ulang email bukti');

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/payments/{$payment->id}/approve")
            ->assertSessionHasErrors('payment');

        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        Mail::assertSent(ReceiptPaidMail::class, 1);
    }

    public function test_reject_requires_reason_and_resident_can_upload_again(): void
    {
        Storage::fake('local');

        $manager = $this->manager();
        $kost = $this->kost($manager);
        $user = $this->residentUser();
        $resident = $this->resident($kost, $user);
        $invoice = app(InvoiceGenerator::class)->createForLease($this->lease($kost, $resident));
        $payment = $this->submittedPayment($invoice, 'payment-proofs/1/lama.jpg');
        $invoice->update(['status' => InvoiceStatus::PendingReview]);

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/payments/{$payment->id}/reject", [])
            ->assertSessionHasErrors('reject_reason');

        $this->assertSame('submitted', $payment->fresh()->status->value);

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/payments/{$payment->id}/reject", [
                'reject_reason' => 'Nominal tidak sesuai',
            ])
            ->assertRedirect();

        $this->assertSame('rejected', $payment->fresh()->status->value);
        $this->assertSame(InvoiceStatus::Rejected, $invoice->fresh()->status);

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/payments/{$payment->id}")
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Nominal tidak sesuai');

        $this->actingAs($user)->post("/resident/invoices/{$invoice->id}/payments", [
            'method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti-baru.jpg'),
        ])->assertRedirect();

        $this->assertSame(2, $invoice->payments()->count());
        $this->assertSame(InvoiceStatus::PendingReview, $invoice->fresh()->status);
    }

    public function test_email_failure_keeps_invoice_paid_and_manager_can_resend(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $user = $this->residentUser();
        $resident = $this->resident($kost, $user);
        $invoice = app(InvoiceGenerator::class)->createForLease($this->lease($kost, $resident));
        $payment = $this->submittedPayment($invoice);

        $mailer = new class extends ReceiptMailer
        {
            public int $calls = 0;

            public bool $fail = true;

            public function send(Payment $payment): void
            {
                $this->calls++;

                if ($this->fail) {
                    throw new RuntimeException('SMTP mati');
                }
            }
        };

        $this->app->instance(ReceiptMailer::class, $mailer);

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/payments/{$payment->id}/approve")
            ->assertSessionHas('warning');

        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        $this->assertSame('approved', $payment->fresh()->status->value);
        $this->assertSame(1, $mailer->calls);

        $mailer->fail = false;

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/payments/{$payment->id}/resend")
            ->assertSessionHas('status');

        $this->assertSame(2, $mailer->calls);
    }

    public function test_other_resident_cannot_open_or_pay_someone_elses_invoice(): void
    {
        $kost = $this->kost();
        $owner = $this->residentUser();
        $other = $this->residentUser(['email' => 'lain@example.test']);
        $resident = $this->resident($kost, $owner);
        $invoice = app(InvoiceGenerator::class)->createForLease($this->lease($kost, $resident));

        $this->actingAs($other)->get("/resident/invoices/{$invoice->id}")->assertNotFound();
        $this->actingAs($other)->post("/resident/invoices/{$invoice->id}/payments", [
            'method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertNotFound();
    }

    public function test_other_manager_cannot_review_a_payment_in_another_kost(): void
    {
        $managerA = $this->manager();
        $managerB = $this->manager();
        $kostA = $this->kost($managerA, ['name' => 'Kos A']);
        $kostB = $this->kost($managerB, ['name' => 'Kos B', 'slug' => 'kos-b-'.uniqid()]);
        $resident = $this->resident($kostA);
        $invoice = app(InvoiceGenerator::class)->createForLease($this->lease($kostA, $resident));
        $payment = $this->submittedPayment($invoice);

        $this->actingAs($managerB)->get("/manage/kosts/{$kostA->id}/payments")->assertNotFound();

        $this->actingAs($managerB)
            ->put("/manage/kosts/{$kostB->id}/payments/{$payment->id}/approve")
            ->assertNotFound();

        $this->assertSame('submitted', $payment->fresh()->status->value);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->fresh()->status);
    }

    public function test_paid_invoice_cannot_accept_a_new_proof(): void
    {
        $user = $this->residentUser();
        $kost = $this->kost();
        $resident = $this->resident($kost, $user);
        $invoice = app(InvoiceGenerator::class)->createForLease($this->lease($kost, $resident));
        $invoice->update(['status' => InvoiceStatus::Paid]);

        $this->actingAs($user)->post("/resident/invoices/{$invoice->id}/payments", [
            'method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasErrors('invoice');

        $this->assertSame(0, $invoice->payments()->count());
    }
}
