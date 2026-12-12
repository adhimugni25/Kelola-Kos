<?php

namespace Tests\Feature;

use App\Enums\FieldType;
use App\Enums\InvoiceStatus;
use App\Enums\LeaseStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\Kost;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\ResidentFieldDefinition;
use App\Models\ResidentFieldValue;
use App\Models\Room;
use App\Models\User;
use App\Services\PaymentReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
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
            'code' => 'A-01',
            'price_monthly' => 750000,
            'status' => 'available',
        ]);
    }

    private function resident(Kost $kost, ?User $user = null, array $attributes = []): Resident
    {
        return Resident::create(array_merge([
            'kost_id' => $kost->id,
            'user_id' => $user?->id,
            'full_name' => $user?->name ?? 'Budi Santoso',
            'phone' => '08123456789',
            'email' => $user?->email ?? 'budi@example.test',
        ], $attributes));
    }

    private function invoice(Kost $kost, Resident $resident, array $attributes = []): Invoice
    {
        $invoice = Invoice::create(array_merge([
            'kost_id' => $kost->id,
            'resident_id' => $resident->id,
            'lease_id' => null,
            'period' => '2026-11',
            'status' => InvoiceStatus::Unpaid,
            'due_date' => '2026-11-20',
        ], $attributes));

        $invoice->items()->create([
            'kind' => 'room',
            'description' => 'Kamar A-01',
            'amount' => 750000,
        ]);

        return $invoice;
    }

    private function approvedPayment(Invoice $invoice, Resident $resident): Payment
    {
        return Payment::create([
            'kost_id' => $invoice->kost_id,
            'invoice_id' => $invoice->id,
            'resident_id' => $resident->id,
            'method' => 'Transfer BRI',
            'proof_path' => 'payment-proofs/'.$invoice->kost_id.'/bukti.jpg',
            'status' => PaymentStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function test_responses_carry_baseline_security_headers(): void
    {
        $this->kost();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=(self)', (string) $response->headers->get('Permissions-Policy'));
        $this->assertStringContainsString(
            "frame-ancestors 'none'",
            (string) $response->headers->get('Content-Security-Policy'),
        );
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_csp_allows_openstreetmap_tiles_used_by_location_picker(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $this->assertStringContainsString(
            'img-src \'self\' data: https://tile.openstreetmap.org',
            (string) $response->headers->get('Content-Security-Policy'),
        );
    }

    public function test_inline_scripts_use_a_nonce_instead_of_unsafe_inline(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertMatchesRegularExpression("/script-src [^;]*'nonce-[^']+'/", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
        $this->assertMatchesRegularExpression("/script-src [^;]*'self'/", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);

        preg_match("/'nonce-([^']+)'/", $csp, $matches);

        $response->assertSee('nonce="'.$matches[1].'"', false);
    }

    public function test_registration_cannot_escalate_role_through_mass_assignment(): void
    {
        $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'password' => 'RahasiaKuat123',
            'password_confirmation' => 'RahasiaKuat123',
            'role' => UserRole::SuperAdmin->value,
        ])->assertRedirect(route('resident.dashboard'));

        $user = User::where('email', 'budi@example.test')->firstOrFail();

        $this->assertSame(UserRole::Resident, $user->role);
    }

    public function test_resident_is_forbidden_from_admin_and_manager_areas(): void
    {
        $user = $this->residentUser();
        $kost = $this->kost($this->manager());

        $this->actingAs($user)->get('/admin/managers')->assertForbidden();
        $this->actingAs($user)->get('/manage')->assertForbidden();
        $this->actingAs($user)->get("/manage/kosts/{$kost->id}/rooms")->assertForbidden();
    }

    public function test_hsts_is_added_only_over_https(): void
    {
        $this->kost();

        $response = $this->get('https://localhost/');

        $response->assertOk();
        $this->assertStringContainsString(
            'max-age=31536000',
            (string) $response->headers->get('Strict-Transport-Security'),
        );
    }

    public function test_sql_injection_payload_cannot_log_in(): void
    {
        User::factory()->create([
            'role' => 'manager',
            'email' => 'pengelola@example.test',
        ]);

        $this->post('/login', [
            'email' => "' OR 1=1 --",
            'password' => "' OR 1=1 --",
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_repeated_failed_logins_are_rate_limited(): void
    {
        User::factory()->create([
            'role' => 'manager',
            'email' => 'pengelola@example.test',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'pengelola@example.test',
                'password' => 'salah-terus',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'email' => 'pengelola@example.test',
            'password' => 'salah-terus',
        ])->assertStatus(429);

        $this->assertGuest();
    }

    public function test_stored_xss_in_kost_name_is_escaped_on_the_public_page(): void
    {
        $payload = "<script>alert('xss')</script>";
        $kost = $this->kost(null, ['name' => $payload]);

        $response = $this->get('/kos/'.$kost->slug);

        $response->assertOk();
        $response->assertDontSee($payload, false);
        $response->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false);
    }

    public function test_manager_cannot_touch_another_managers_kost(): void
    {
        $managerA = $this->manager();
        $managerB = $this->manager();
        $kostA = $this->kost($managerA);

        $this->actingAs($managerB)
            ->get("/manage/kosts/{$kostA->id}/rooms")
            ->assertNotFound();

        $this->actingAs($managerB)
            ->post("/manage/kosts/{$kostA->id}/rooms", [
                'code' => 'B-01',
                'price_monthly' => 500000,
            ])
            ->assertNotFound();

        $this->assertSame(0, Room::count());
    }

    public function test_resident_cannot_read_another_residents_invoice_or_proof(): void
    {
        Storage::fake('local');

        $kost = $this->kost();
        $owner = $this->resident($kost, $this->residentUser(['email' => 'owner@example.test']));
        $other = $this->resident($kost, $this->residentUser(['email' => 'other@example.test']));
        $invoice = $this->invoice($kost, $owner);
        $payment = $this->approvedPayment($invoice, $owner);

        Storage::disk('local')->put($payment->proof_path, 'rahasia');

        $this->actingAs($other->user)
            ->get("/resident/invoices/{$invoice->id}")
            ->assertNotFound();

        $this->actingAs($other->user)
            ->get("/resident/payments/{$payment->id}/proof")
            ->assertNotFound();

        $this->actingAs($owner->user)
            ->get("/resident/invoices/{$invoice->id}")
            ->assertOk();

        $this->actingAs($owner->user)
            ->get("/resident/payments/{$payment->id}/proof")
            ->assertOk();
    }

    public function test_ktp_documents_are_private_and_only_visible_to_the_owner_or_kost_manager(): void
    {
        Storage::fake('local');

        $manager = $this->manager();
        $kost = $this->kost($manager);
        $owner = $this->resident($kost, $this->residentUser(['email' => 'owner@example.test']));
        $other = $this->resident($kost, $this->residentUser(['email' => 'other@example.test']));

        $definition = ResidentFieldDefinition::create([
            'kost_id' => $kost->id,
            'key' => 'ktp',
            'label' => 'KTP',
            'type' => FieldType::File,
            'is_required' => true,
        ]);

        Storage::disk('local')->put('resident-files/'.$kost->id.'/ktp.jpg', 'ktp');

        $value = ResidentFieldValue::create([
            'resident_id' => $owner->id,
            'field_definition_id' => $definition->id,
            'value' => 'resident-files/'.$kost->id.'/ktp.jpg',
        ]);

        $this->actingAs($other->user)
            ->get("/resident/documents/{$value->id}")
            ->assertNotFound();

        $this->actingAs($owner->user)
            ->get("/resident/documents/{$value->id}")
            ->assertOk();

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/documents/{$value->id}")
            ->assertOk();

        $otherManager = $this->manager();

        $this->actingAs($otherManager)
            ->get("/manage/kosts/{$kost->id}/documents/{$value->id}")
            ->assertNotFound();
    }

    public function test_uploaded_proofs_live_on_the_private_disk_not_under_public(): void
    {
        Storage::fake('local');

        $kost = $this->kost();
        $resident = $this->resident($kost, $this->residentUser());
        $invoice = $this->invoice($kost, $resident);

        $this->actingAs($resident->user)
            ->post("/resident/invoices/{$invoice->id}/payments", [
                'method' => 'Transfer BRI',
                'proof' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertRedirect();

        $payment = Payment::firstOrFail();

        $this->assertStringStartsWith('payment-proofs/'.$kost->id.'/', $payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);

        $root = str_replace('\\', '/', (string) config('filesystems.disks.local.root'));
        $this->assertStringContainsString('storage/app/private', $root);
        $this->assertStringNotContainsString('public', $root);
        $this->assertFileDoesNotExist(public_path($payment->proof_path));
    }

    public function test_weak_registration_password_is_rejected_and_passwords_are_hashed(): void
    {
        $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'password' => 'pendek1',
            'password_confirmation' => 'pendek1',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'budi@example.test']);

        $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'password' => 'RahasiaKuat123',
            'password_confirmation' => 'RahasiaKuat123',
        ])->assertRedirect(route('resident.dashboard'));

        $user = User::where('email', 'budi@example.test')->firstOrFail();

        $this->assertNotSame('RahasiaKuat123', $user->password);
        $this->assertTrue(Hash::check('RahasiaKuat123', $user->password));
    }

    public function test_forged_or_tampered_receipt_qr_is_rejected(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);
        $resident = $this->resident($kost);
        $lease = Lease::create([
            'kost_id' => $kost->id,
            'room_id' => $this->room($kost)->id,
            'resident_id' => $resident->id,
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->addMonthNoOverflow()->subDay(),
            'duration_months' => 2,
            'pay_mode' => 'monthly',
            'status' => LeaseStatus::Active,
        ]);
        $invoice = $this->invoice($kost, $resident, [
            'lease_id' => $lease->id,
            'status' => InvoiceStatus::Paid,
        ]);
        $payment = $this->approvedPayment($invoice, $resident);
        $receipt = app(PaymentReceiptService::class)->issue($payment);

        $this->get('/bukti/'.$receipt->public_code.'?sig=palsu')->assertNotFound();

        $this->get('/bukti/'.$receipt->public_code.'?sig='.$receipt->signature)->assertOk();

        $otherReceipt = app(PaymentReceiptService::class)->issue(
            $this->approvedPayment(
                $this->invoice($kost, $resident, ['period' => '2026-10']),
                $resident,
            ),
        );

        // Tanda milik bukti lain tidak boleh dipakai untuk bukti ini.
        $this->get('/bukti/'.$receipt->public_code.'?sig='.$otherReceipt->signature)->assertNotFound();
    }

    public function test_manager_scan_rejects_a_forged_receipt_from_another_kost(): void
    {
        $managerA = $this->manager();
        $managerB = $this->manager();
        $kostA = $this->kost($managerA, ['name' => 'Kos A']);
        $kostB = $this->kost($managerB, ['name' => 'Kos B', 'slug' => 'kos-b-'.uniqid()]);

        $resident = $this->resident($kostA);
        $payment = $this->approvedPayment($this->invoice($kostA, $resident), $resident);
        $receipt = app(PaymentReceiptService::class)->issue($payment);

        $this->actingAs($managerB)
            ->from("/manage/kosts/{$kostB->id}/scan")
            ->post("/manage/kosts/{$kostB->id}/scan", [
                'code' => $receipt->url(),
            ])
            ->assertRedirect('/manage/kosts/'.$kostB->id.'/scan')
            ->assertSessionHasErrors('code');

        $this->actingAs($managerB)
            ->post("/manage/kosts/{$kostB->id}/scan", [
                'code' => 'https://example.test/bukti/'.$receipt->public_code.'?sig=palsu',
            ])
            ->assertSessionHasErrors('code');
    }
}
