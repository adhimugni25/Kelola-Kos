<?php

namespace Tests\Feature;

use App\Models\Kost;
use App\Models\Room;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_operational_tables_exist(): void
    {
        $tables = [
            'kosts',
            'kost_managers',
            'rooms',
            'room_facilities',
            'shared_facilities',
            'personal_services',
            'resident_field_definitions',
            'residents',
            'resident_field_values',
            'leases',
            'service_subscriptions',
            'invoices',
            'invoice_items',
            'payments',
            'payment_receipts',
            'imports',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} belum ada.");
        }
    }

    public function test_same_room_code_is_allowed_in_different_kosts(): void
    {
        $kostA = Kost::create([
            'name' => 'Kos A',
            'slug' => 'kos-a',
            'address' => 'Jl. A',
            'gender_policy' => 'mixed',
            'is_public' => true,
        ]);

        $kostB = Kost::create([
            'name' => 'Kos B',
            'slug' => 'kos-b',
            'address' => 'Jl. B',
            'gender_policy' => 'female',
            'is_public' => false,
        ]);

        Room::create(['kost_id' => $kostA->id, 'code' => 'A1-1', 'price_monthly' => 750000]);
        Room::create(['kost_id' => $kostB->id, 'code' => 'A1-1', 'price_monthly' => 900000]);

        $this->assertSame(2, Room::count());
    }

    public function test_duplicate_room_code_is_rejected_within_the_same_kost(): void
    {
        $kost = Kost::create([
            'name' => 'Kos A',
            'slug' => 'kos-a',
            'address' => 'Jl. A',
            'gender_policy' => 'male',
            'is_public' => true,
        ]);

        Room::create(['kost_id' => $kost->id, 'code' => 'B2-2', 'price_monthly' => 700000]);

        $this->expectException(QueryException::class);

        Room::create(['kost_id' => $kost->id, 'code' => 'B2-2', 'price_monthly' => 700000]);
    }
}
