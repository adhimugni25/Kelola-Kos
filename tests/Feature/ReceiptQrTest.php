<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\LeaseStatus;
use App\Enums\UserRole;
use App\Mail\InvoiceIssuedMail;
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
use App\Services\PaymentReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReceiptQrTest extends TestCase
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

    private function room(Kost $kost): Room
    {
        return Room::create([
            'kost_id' => $kost->id,
            'code' => 'A1-1',
            'price_monthly' => 750000,
            'status' => 'available',
        ]);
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

    private function invoice(Kost $kost, Resident $resident): Invoice
    {
        $lease = Lease::create([
            'kost_id' => $kost->id,
            'room_id' => $this->room($kost)->id,
            'resident_id' => $resident->id,
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->addMonth()->subDay(),
            'duration_months' => 1,
            'pay_mode' => 'monthly',
            'status' => LeaseStatus::Active,
        ]);

        return app(InvoiceGenerator::class)->createForLease($lease);
    }

    private function service(Kost $kost): PersonalService
    {
        return $kost->personalServices()->create([
            'name' => 'WiFi',
            'price_monthly' => 50000,
            'is_active' => true,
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

    private function approve(User $manager, Kost $kost, Payment $payment): void
    {
        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/payments/{$payment->id}/approve")
            ->assertRedirect();
    }

    public function test_approving_payment_creates_receipt_with_hmac_signature_and_email_qr(): void
    {
        Mail::fake();

        $manager = $this->manager();
        $kost = $this->kost($manager);
        $user = $this->residentUser();
        $resident = $this->resident($kost, $user);
        $invoice = $this->invoice($kost, $resident);
        $payment = $this->submittedPayment($invoice);

        $this->approve($manager, $kost, $payment);

        $receipt = $payment->fresh()->receipt;

        $this->assertNotNull($receipt);
        $this->assertSame(
            hash_hmac(
                'sha256',
                $receipt->public_code.'|'.$payment->id,
                (string) config('kelola.receipt_hmac_key'),
            ),
            $receipt->signature,
        );
        $this->assertNotNull($receipt->emailed_at);
        $this->assertTrue(app(PaymentReceiptService::class)->verify($receipt, $receipt->signature));

        Mail::assertSent(ReceiptPaidMail::class, function (ReceiptPaidMail $mail) {
            return str_contains($mail->render(), 'data:image/png;base64,');
        });
    }

    public function test_receipt_page_requires_a_valid_signature(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $resident = $this->resident($kost);
        $invoice = $this->invoice($kost, $resident);
        $payment = $this->submittedPayment($invoice);
        $payment->update(['status' => 'approved']);
        $invoice->update(['status' => InvoiceStatus::Paid]);

        $receipt = app(PaymentReceiptService::class)->issue($payment);

        $this->get($receipt->url())
            ->assertOk()
            ->assertSee('Kos Melati')
            ->assertSee('Budi Santoso')
            ->assertSee($invoice->period)
            ->assertSee('Rp750.000')
            ->assertSee('Lunas');

        $this->get('/bukti/'.$receipt->public_code.'?sig=palsu')->assertNotFound();
        $this->get('/bukti/'.$receipt->public_code)->assertNotFound();
        $this->get('/bukti/tidak-ada?sig='.$receipt->signature)->assertNotFound();
    }

    public function test_web_receipt_and_email_use_the_same_qr(): void
    {
        Mail::fake();

        $manager = $this->manager();
        $kost = $this->kost($manager);
        $user = $this->residentUser();
        $resident = $this->resident($kost, $user);
        $invoice = $this->invoice($kost, $resident);
        $payment = $this->submittedPayment($invoice);

        $this->approve($manager, $kost, $payment);

        $receipt = $payment->fresh()->receipt;

        $page = $this->get($receipt->url())->getContent();
        $mail = (new ReceiptPaidMail($payment->fresh()->load('invoice.items', 'invoice.kost', 'invoice.resident')))->render();

        $this->assertSame(1, preg_match('/data:image\/png;base64,[A-Za-z0-9+\/=]+/', $page, $pageQr));
        $this->assertSame(1, preg_match('/data:image\/png;base64,[A-Za-z0-9+\/=]+/', $mail, $mailQr));
        $this->assertSame($pageQr[0], $mailQr[0]);
    }

    public function test_manager_scan_rejects_wrong_signature_without_showing_data(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $resident = $this->resident($kost);
        $invoice = $this->invoice($kost, $resident);
        $payment = $this->submittedPayment($invoice);
        $payment->update(['status' => 'approved']);
        $receipt = app(PaymentReceiptService::class)->issue($payment);

        $tampered = '/bukti/'.$receipt->public_code.'?sig=palsu';

        $this->actingAs($manager)
            ->from("/manage/kosts/{$kost->id}/scan")
            ->post("/manage/kosts/{$kost->id}/scan", ['code' => $tampered])
            ->assertRedirect("/manage/kosts/{$kost->id}/scan")
            ->assertSessionHasErrors('code');

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/scan")
            ->assertOk()
            ->assertDontSee($resident->full_name);
    }

    public function test_manager_scan_rejects_receipt_from_another_kost(): void
    {
        $managerA = $this->manager();
        $managerB = $this->manager();
        $kostA = $this->kost($managerA, ['name' => 'Kos A']);
        $kostB = $this->kost($managerB, ['name' => 'Kos B', 'slug' => 'kos-b-'.uniqid()]);
        $resident = $this->resident($kostA);
        $invoice = $this->invoice($kostA, $resident);
        $payment = $this->submittedPayment($invoice);
        $payment->update(['status' => 'approved']);
        $receipt = app(PaymentReceiptService::class)->issue($payment);

        $this->actingAs($managerB)
            ->from("/manage/kosts/{$kostB->id}/scan")
            ->post("/manage/kosts/{$kostB->id}/scan", ['code' => $receipt->url()])
            ->assertSessionHasErrors('code');
    }

    public function test_manager_scan_shows_matching_transaction(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $resident = $this->resident($kost);
        $invoice = $this->invoice($kost, $resident);
        $payment = $this->submittedPayment($invoice);
        $payment->update(['status' => 'approved']);
        $invoice->update(['status' => InvoiceStatus::Paid]);
        $receipt = app(PaymentReceiptService::class)->issue($payment);

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/scan", ['code' => $receipt->url()])
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee($invoice->period)
            ->assertSee('Rp750.000')
            ->assertSee('Lunas');
    }

    public function test_manager_scan_page_exposes_camera_scanner_and_manual_fallback(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Manager]);
        $kost = Kost::create([
            'name' => 'Kos Scan Kamera',
            'slug' => 'kos-scan-kamera-'.uniqid(),
            'address' => 'Jl. Kamera 1',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);
        $kost->managers()->attach($manager);

        $this->actingAs($manager)
            ->get(route('manage.kosts.scan.index', $kost))
            ->assertOk()
            ->assertSee('data-qr-scanner', false)
            ->assertSee('id="qr-reader"', false)
            ->assertSee('data-qr-reader', false)
            ->assertSee('data-qr-start', false)
            ->assertSee('data-qr-stop', false)
            ->assertSee('data-qr-status', false)
            ->assertSee('id="code"', false)
            ->assertSee('action="'.route('manage.kosts.scan.store', $kost).'"', false);
    }

    public function test_manager_repairs_an_unpaid_invoice_without_creating_a_second_payment(): void
    {
        Mail::fake();

        $manager = $this->manager();
        $kost = $this->kost($manager);
        $resident = $this->resident($kost);
        $invoice = $this->invoice($kost, $resident);
        $payment = $this->submittedPayment($invoice);
        $receipt = app(PaymentReceiptService::class)->issue($payment);

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/scan", ['code' => $receipt->url()])
            ->assertOk()
            ->assertSee('Ubah status jadi lunas');

        $this->actingAs($manager)
            ->put("/manage/kosts/{$kost->id}/payments/{$payment->id}/mark-paid")
            ->assertRedirect();

        $payment->refresh();
        $invoice->refresh();

        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame('approved', $payment->status->value);
        $this->assertSame($manager->id, $payment->reviewed_by);
        $this->assertNotNull($payment->reviewed_at);
        $this->assertSame(1, $invoice->payments()->count());
        $this->assertNotNull($payment->receipt);
        Mail::assertSent(ReceiptPaidMail::class);
    }

    public function test_booking_sends_the_invoice_issued_email(): void
    {
        Mail::fake();

        $resident = $this->residentUser();
        $kost = $this->kost();
        $room = $this->room($kost);
        $service = $this->service($kost);

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/identity", [
            'full_name' => $resident->name,
            'phone' => '08123456789',
            'email' => $resident->email,
        ]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/room", ['room_id' => $room->id]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/services", ['services' => [$service->id]]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/period", [
            'duration_months' => 1,
            'pay_mode' => 'monthly',
        ]);

        $channel = PaymentChannel::create([
            'kost_id' => $kost->id,
            'type' => 'bank_transfer',
            'label' => 'BRI',
            'provider' => 'BRI',
            'account_name' => 'Pemilik Kos',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);

        $this->actingAs($resident)->post("/resident/book/{$kost->id}/payment", [
            'payment_channel_id' => $channel->id,
        ]);
        $this->actingAs($resident)->post("/resident/book/{$kost->id}/confirm");

        Mail::assertSent(InvoiceIssuedMail::class, function (InvoiceIssuedMail $mail) use ($resident) {
            return $mail->hasTo($resident->email)
                && str_contains($mail->render(), 'WiFi')
                && str_contains($mail->render(), 'Rp800.000');
        });
    }

    public function test_other_resident_cannot_open_the_receipt_page_of_an_invoice(): void
    {
        $kost = $this->kost();
        $owner = $this->residentUser();
        $other = $this->residentUser(['email' => 'lain@example.test']);
        $resident = $this->resident($kost, $owner);
        $invoice = $this->invoice($kost, $resident);
        $payment = $this->submittedPayment($invoice);
        $payment->update(['status' => 'approved']);
        $invoice->update(['status' => InvoiceStatus::Paid]);
        app(PaymentReceiptService::class)->issue($payment);

        $this->actingAs($owner)
            ->get("/resident/invoices/{$invoice->id}/receipt")
            ->assertOk()
            ->assertSee('data:image/png;base64,', false);

        $this->actingAs($other)
            ->get("/resident/invoices/{$invoice->id}/receipt")
            ->assertNotFound();
    }
}
