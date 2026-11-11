<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\ImportStatus;
use App\Models\Import;
use App\Models\Invoice;
use App\Models\Kost;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportReportTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        return User::factory()->create(['role' => 'manager']);
    }

    private function kost(User $manager, array $attributes = []): Kost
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

        $kost->managers()->attach($manager);

        return $kost;
    }

    private function room(Kost $kost, string $code, int $price, string $status = 'available'): Room
    {
        return Room::create([
            'kost_id' => $kost->id,
            'code' => $code,
            'price_monthly' => $price,
            'status' => $status,
        ]);
    }

    private function resident(Kost $kost, string $name, string $email): Resident
    {
        return Resident::create([
            'kost_id' => $kost->id,
            'full_name' => $name,
            'phone' => '08123456789',
            'email' => $email,
        ]);
    }

    private function invoice(Kost $kost, Resident $resident, string $period, int $amount, string $status): Invoice
    {
        $invoice = Invoice::create([
            'kost_id' => $kost->id,
            'resident_id' => $resident->id,
            'lease_id' => null,
            'period' => $period,
            'status' => $status,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

        $invoice->items()->create([
            'kind' => 'room',
            'description' => 'Tagihan '.$period,
            'amount' => $amount,
        ]);

        return $invoice;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function csv(string $name, array $lines): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, implode("\n", $lines));
    }

    private function xlsx(string $fixture = 'rooms.xlsx'): UploadedFile
    {
        return new UploadedFile(
            base_path('tests/Fixtures/'.$fixture),
            $fixture,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    public function test_uploading_rooms_csv_shows_a_preview_before_saving_and_preserves_codes(): void
    {
        Storage::fake('local');

        $manager = $this->manager();
        $kost = $this->kost($manager);

        $response = $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/imports", [
            'kind' => 'rooms',
            'file' => $this->csv('kamar.csv', [
                'code,price_monthly,status',
                'A-01,750000,available',
                'B-02,"1.250.000",occupied',
            ]),
        ]);

        $import = Import::firstOrFail();

        $response->assertRedirect(route('manage.kosts.imports.show', [$kost, $import]));
        $this->assertSame(0, Room::count());
        $this->assertSame(ImportStatus::Uploaded, $import->status);
        Storage::disk('local')->assertExists($import->stored_path);

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/imports/{$import->id}")
            ->assertOk()
            ->assertSee('Pratinjau')
            ->assertSee('A-01')
            ->assertSee('B-02')
            ->assertSee('1.250.000');

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/imports/{$import->id}/confirm")
            ->assertRedirect(route('manage.kosts.imports.index', $kost));

        $this->assertDatabaseHas('rooms', [
            'kost_id' => $kost->id,
            'code' => 'A-01',
            'price_monthly' => 750000,
        ]);
        $this->assertDatabaseHas('rooms', [
            'kost_id' => $kost->id,
            'code' => 'B-02',
            'price_monthly' => 1250000,
        ]);
        $this->assertSame(ImportStatus::Processed, $import->fresh()->status);
    }

    public function test_reimporting_a_room_updates_it_without_changing_the_code(): void
    {
        Storage::fake('local');

        $manager = $this->manager();
        $kost = $this->kost($manager);
        $this->room($kost, 'A-01', 700000);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/imports", [
            'kind' => 'rooms',
            'file' => $this->csv('kamar.csv', [
                'code,price_monthly',
                'A-01,950000',
            ]),
        ]);
        $import = Import::firstOrFail();

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/imports/{$import->id}/confirm")
            ->assertRedirect();

        $this->assertSame(1, Room::count());
        $this->assertSame('A-01', Room::firstOrFail()->code);
        $this->assertSame(950000, Room::firstOrFail()->price_monthly);
    }

    public function test_xlsx_rooms_are_read_from_the_uploaded_file(): void
    {
        Storage::fake('local');

        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/imports", [
            'kind' => 'rooms',
            'file' => $this->xlsx(),
        ]);

        $import = Import::firstOrFail();

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/imports/{$import->id}")
            ->assertOk()
            ->assertSee('A-01')
            ->assertSee('B-02');

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/imports/{$import->id}/confirm")
            ->assertRedirect();

        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => 'A-01', 'price_monthly' => 900000]);
        $this->assertDatabaseHas('rooms', ['kost_id' => $kost->id, 'code' => 'B-02', 'price_monthly' => 1250000]);
    }

    public function test_other_file_types_are_rejected_without_storing_an_import(): void
    {
        Storage::fake('local');

        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/imports", [
                'kind' => 'rooms',
                'file' => UploadedFile::fake()->create('kamar.xls', 20, 'application/vnd.ms-excel'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Import::count());
        Storage::disk('local')->assertDirectoryEmpty('imports');
    }

    public function test_invalid_rows_are_reported_and_nothing_is_saved(): void
    {
        Storage::fake('local');

        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/imports", [
            'kind' => 'rooms',
            'file' => $this->csv('kamar.csv', [
                'code,price_monthly',
                ',750000',
                'B-02,bukan-angka',
            ]),
        ]);

        $import = Import::firstOrFail();

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/imports/{$import->id}")
            ->assertOk()
            ->assertSee('Kode kamar wajib diisi')
            ->assertSee('Harga bulanan harus berupa angka');

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/imports/{$import->id}/confirm")
            ->assertSessionHasErrors('import');

        $this->assertSame(0, Room::count());
        $this->assertSame(ImportStatus::Failed, $import->fresh()->status);
    }

    public function test_residents_are_created_and_updated_by_email(): void
    {
        Storage::fake('local');

        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/imports", [
            'kind' => 'residents',
            'file' => $this->csv('penghuni.csv', [
                'full_name,phone,email',
                'Budi Santoso,08123456789,budi@example.test',
            ]),
        ]);
        $first = Import::firstOrFail();

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/imports/{$first->id}/confirm")
            ->assertRedirect();

        $this->assertDatabaseHas('residents', [
            'kost_id' => $kost->id,
            'full_name' => 'Budi Santoso',
            'email' => 'budi@example.test',
        ]);

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/imports", [
            'kind' => 'residents',
            'file' => $this->csv('penghuni-baru.csv', [
                'full_name,phone,email',
                'Budi Santoso Baru,089999999,budi@example.test',
            ]),
        ]);
        $second = Import::orderByDesc('id')->firstOrFail();

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/imports/{$second->id}/confirm")
            ->assertRedirect();

        $this->assertSame(1, Resident::count());
        $this->assertSame('Budi Santoso Baru', Resident::firstOrFail()->full_name);
        $this->assertSame('089999999', Resident::firstOrFail()->phone);
    }

    public function test_invoices_are_imported_once_and_reuploading_does_not_duplicate_items(): void
    {
        Storage::fake('local');

        $manager = $this->manager();
        $kost = $this->kost($manager);
        $this->resident($kost, 'Budi Santoso', 'budi@example.test');

        $lines = [
            'resident_email,period,amount,status,description',
            'budi@example.test,2026-10,800000,lunas,Tagihan lama',
        ];

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/imports", [
            'kind' => 'invoices',
            'file' => $this->csv('tagihan.csv', $lines),
        ]);
        $first = Import::firstOrFail();

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/imports/{$first->id}/confirm")
            ->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $this->assertSame('2026-10', $invoice->period);
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame(800000, $invoice->total());

        $this->actingAs($manager)->post("/manage/kosts/{$kost->id}/imports", [
            'kind' => 'invoices',
            'file' => $this->csv('tagihan-lagi.csv', $lines),
        ]);
        $second = Import::orderByDesc('id')->firstOrFail();

        $this->actingAs($manager)
            ->post("/manage/kosts/{$kost->id}/imports/{$second->id}/confirm")
            ->assertRedirect();

        $this->assertSame(1, Invoice::count());
        $this->assertSame(1, Invoice::firstOrFail()->items()->count());
    }

    public function test_manager_cannot_open_or_confirm_an_import_from_another_kost(): void
    {
        Storage::fake('local');

        $managerA = $this->manager();
        $managerB = $this->manager();
        $kostA = $this->kost($managerA, ['name' => 'Kos A']);
        $kostB = $this->kost($managerB, ['name' => 'Kos B', 'slug' => 'kos-b-'.uniqid()]);

        $this->actingAs($managerA)->post("/manage/kosts/{$kostA->id}/imports", [
            'kind' => 'rooms',
            'file' => $this->csv('kamar.csv', ['code,price_monthly', 'A-01,750000']),
        ]);
        $import = Import::firstOrFail();

        $this->actingAs($managerB)
            ->post("/manage/kosts/{$kostA->id}/imports", [
                'kind' => 'rooms',
                'file' => $this->csv('lain.csv', ['code,price_monthly', 'X-01,100000']),
            ])
            ->assertNotFound();

        $this->actingAs($managerB)
            ->get("/manage/kosts/{$kostB->id}/imports/{$import->id}")
            ->assertNotFound();

        $this->actingAs($managerB)
            ->post("/manage/kosts/{$kostB->id}/imports/{$import->id}/confirm")
            ->assertNotFound();

        $this->assertSame(0, Room::count());
        $this->assertSame(ImportStatus::Uploaded, $import->fresh()->status);
    }

    public function test_report_shows_occupancy_and_invoice_recap_for_the_selected_period(): void
    {
        $manager = $this->manager();
        $kost = $this->kost($manager);

        $this->room($kost, 'A-01', 750000, 'occupied');
        $this->room($kost, 'B-02', 850000, 'available');
        $this->room($kost, 'C-03', 950000, 'booked');

        $budi = $this->resident($kost, 'Budi Santoso', 'budi@example.test');
        $sari = $this->resident($kost, 'Sari Dewi', 'sari@example.test');
        $this->invoice($kost, $budi, '2026-10', 800000, 'paid');
        $this->invoice($kost, $sari, '2026-10', 750000, 'unpaid');
        $this->invoice($kost, $sari, '2026-09', 750000, 'paid');

        $this->actingAs($manager)
            ->get("/manage/kosts/{$kost->id}/reports?period=2026-10")
            ->assertOk()
            ->assertSee('Okupansi')
            ->assertSee('33%')
            ->assertSee('Budi Santoso')
            ->assertSee('Sari Dewi')
            ->assertSee('Rp800.000')
            ->assertSee('Rp750.000')
            ->assertDontSee('2026-09');
    }

    public function test_csv_export_uses_the_same_filtered_query_and_never_leaks_another_kost(): void
    {
        $managerA = $this->manager();
        $managerB = $this->manager();
        $kostA = $this->kost($managerA, ['name' => 'Kos A']);
        $kostB = $this->kost($managerB, ['name' => 'Kos B', 'slug' => 'kos-b-'.uniqid()]);

        $this->room($kostA, 'A-01', 750000, 'occupied');
        $this->room($kostA, 'B-02', 850000, 'available');

        $budi = $this->resident($kostA, 'Budi Santoso', 'budi@example.test');
        $this->invoice($kostA, $budi, '2026-10', 800000, 'paid');

        $rahasia = $this->resident($kostB, 'Penghuni Kos Lain', 'lain@example.test');
        $this->invoice($kostB, $rahasia, '2026-10', 999000, 'unpaid');

        $response = $this->actingAs($managerA)
            ->get("/manage/kosts/{$kostA->id}/reports/export?period=2026-10");

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('okupansi', $csv);
        $this->assertStringContainsString('Budi Santoso', $csv);
        $this->assertStringContainsString('800000', $csv);
        $this->assertStringContainsString('50%', $csv);
        $this->assertStringNotContainsString('Penghuni Kos Lain', $csv);
        $this->assertStringNotContainsString('999000', $csv);
    }
}
