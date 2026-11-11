<?php

namespace App\Services\Import;

use App\Enums\ImportKind;
use App\Enums\InvoiceItemKind;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\Invoice;
use App\Models\Kost;
use App\Models\Resident;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class KostImportService
{
    private const ALIASES = [
        'rooms' => [
            'code' => ['code', 'kode', 'kode_kamar', 'room_code'],
            'price_monthly' => ['price_monthly', 'harga_bulanan', 'harga', 'price', 'tarif'],
            'name' => ['name', 'nama', 'nama_kamar'],
            'status' => ['status'],
            'description' => ['description', 'deskripsi', 'keterangan'],
            'facilities' => ['facilities', 'fasilitas'],
        ],
        'residents' => [
            'full_name' => ['full_name', 'nama', 'nama_lengkap', 'name'],
            'phone' => ['phone', 'telepon', 'no_hp', 'nomor_hp', 'hp', 'whatsapp'],
            'email' => ['email', 'surel'],
        ],
        'invoices' => [
            'resident_email' => ['resident_email', 'email_penghuni', 'email', 'surel'],
            'period' => ['period', 'periode', 'bulan'],
            'amount' => ['amount', 'nominal', 'total', 'jumlah', 'tagihan'],
            'due_date' => ['due_date', 'jatuh_tempo', 'tenggat'],
            'status' => ['status'],
            'description' => ['description', 'deskripsi', 'keterangan'],
        ],
    ];

    private const LABELS = [
        'rooms' => [
            'code' => 'Kode kamar',
            'price_monthly' => 'Harga bulanan',
            'name' => 'Nama kamar',
            'status' => 'Status',
            'description' => 'Deskripsi',
            'facilities' => 'Fasilitas',
        ],
        'residents' => [
            'full_name' => 'Nama lengkap',
            'phone' => 'Telepon',
            'email' => 'Email',
        ],
        'invoices' => [
            'resident_email' => 'Email penghuni',
            'period' => 'Periode',
            'amount' => 'Nominal',
            'due_date' => 'Jatuh tempo',
            'status' => 'Status',
            'description' => 'Deskripsi',
        ],
    ];

    private const REQUIRED = [
        'rooms' => ['code', 'price_monthly'],
        'residents' => ['full_name', 'phone', 'email'],
        'invoices' => ['resident_email', 'period', 'amount'],
    ];

    public function __construct(private readonly SpreadsheetReader $reader)
    {
    }

    /**
     * Baca file dan hasilkan pratinjau tanpa menyentuh database.
     *
     * @return array{labels: array<string, string>, rows: array<int, array{line: int, data: array<string, mixed>}>, errors: array<int, string>}
     */
    public function plan(ImportKind $kind, string $path, Kost $kost): array
    {
        $labels = self::LABELS[$kind->value];

        try {
            $rows = $this->reader->rows($path);
        } catch (Throwable $exception) {
            return [
                'labels' => $labels,
                'rows' => [],
                'errors' => ['File tidak bisa dibaca: '.$exception->getMessage()],
            ];
        }

        if ($rows === []) {
            return [
                'labels' => $labels,
                'rows' => [],
                'errors' => ['File kosong atau tidak punya baris data.'],
            ];
        }

        $headers = array_map(fn ($header) => $this->normalizeHeader((string) $header), $rows[0]);
        $columns = [];
        $missing = [];

        foreach (self::ALIASES[$kind->value] as $key => $aliases) {
            $index = null;

            foreach ($headers as $position => $header) {
                if (in_array($header, $aliases, true)) {
                    $index = $position;
                    break;
                }
            }

            if ($index === null) {
                if (in_array($key, self::REQUIRED[$kind->value], true)) {
                    $missing[] = $labels[$key];
                }

                continue;
            }

            $columns[$key] = $index;
        }

        if ($missing !== []) {
            return [
                'labels' => $labels,
                'rows' => [],
                'errors' => ['Header wajib tidak ditemukan: '.implode(', ', $missing).'.'],
            ];
        }

        $residentsByEmail = $kind === ImportKind::Invoices
            ? $this->residentsByEmail($kost)
            : [];

        $planned = [];
        $errors = [];
        $seen = [];

        foreach (array_slice($rows, 1) as $index => $row) {
            $line = $index + 2;

            if (trim(implode('', array_map(fn ($value) => (string) $value, $row))) === '') {
                continue;
            }

            [$data, $rowErrors] = match ($kind) {
                ImportKind::Rooms => $this->planRoomRow($row, $columns),
                ImportKind::Residents => $this->planResidentRow($row, $columns),
                ImportKind::Invoices => $this->planInvoiceRow($row, $columns, $residentsByEmail),
            };

            $key = match ($kind) {
                ImportKind::Rooms => $data['code'],
                ImportKind::Residents => strtolower((string) $data['email']),
                ImportKind::Invoices => $data['resident_id'].'|'.$data['period'],
            };

            if ($rowErrors === [] && isset($seen[$key])) {
                $rowErrors[] = $kind === ImportKind::Rooms
                    ? 'Kode kamar muncul lebih dari sekali di file.'
                    : 'Baris ini muncul lebih dari sekali di file.';
            }

            if ($rowErrors !== []) {
                foreach ($rowErrors as $error) {
                    $errors[] = "Baris {$line}: {$error}";
                }

                continue;
            }

            $seen[$key] = true;
            $planned[] = ['line' => $line, 'data' => $data];
        }

        if ($planned === [] && $errors === []) {
            $errors[] = 'Tidak ada baris data yang bisa diimpor.';
        }

        return [
            'labels' => $labels,
            'rows' => $planned,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array{rows: array<int, array{line: int, data: array<string, mixed>}>}  $plan
     * @return array{created: int, updated: int}
     */
    public function apply(ImportKind $kind, array $plan, Kost $kost): array
    {
        return DB::transaction(function () use ($kind, $plan, $kost): array {
            $counts = ['created' => 0, 'updated' => 0];

            foreach ($plan['rows'] as $row) {
                match ($kind) {
                    ImportKind::Rooms => $this->applyRoom($kost, $row['data'], $counts),
                    ImportKind::Residents => $this->applyResident($kost, $row['data'], $counts),
                    ImportKind::Invoices => $this->applyInvoice($kost, $row['data'], $counts),
                };
            }

            return $counts;
        });
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $columns
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private function planRoomRow(array $row, array $columns): array
    {
        $errors = [];
        $code = $this->value($row, $columns, 'code');

        if ($code === '') {
            $errors[] = 'Kode kamar wajib diisi.';
        } elseif (mb_strlen($code) > 40) {
            $errors[] = 'Kode kamar maksimal 40 karakter.';
        }

        $price = $this->parseAmount($this->value($row, $columns, 'price_monthly'));

        if ($price === null) {
            $errors[] = 'Harga bulanan harus berupa angka.';
        } elseif ($price > 1000000000) {
            $errors[] = 'Harga bulanan di luar batas.';
        }

        $status = null;

        if (isset($columns['status'])) {
            $rawStatus = $this->value($row, $columns, 'status');
            $status = $this->roomStatus($rawStatus);

            if ($status === null && $rawStatus !== '') {
                $errors[] = 'Status kamar tidak dikenal.';
            }

            $status ??= RoomStatus::Available->value;
        }

        $data = [
            'code' => $code,
            'price_monthly' => $price,
            'status' => $status,
        ];

        if (isset($columns['name'])) {
            $data['name'] = $this->value($row, $columns, 'name') ?: null;
        }

        if (isset($columns['description'])) {
            $data['description'] = $this->value($row, $columns, 'description') ?: null;
        }

        if (isset($columns['facilities'])) {
            $raw = $this->value($row, $columns, 'facilities');
            $data['facilities'] = $raw === ''
                ? []
                : collect(preg_split('/[\r\n|;]+/', $raw))
                    ->map(fn (string $name) => trim($name))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
        }

        return [$data, $errors];
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $columns
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private function planResidentRow(array $row, array $columns): array
    {
        $errors = [];
        $name = $this->value($row, $columns, 'full_name');
        $phone = $this->value($row, $columns, 'phone');
        $email = strtolower($this->value($row, $columns, 'email'));

        if ($name === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        } elseif (mb_strlen($name) > 255) {
            $errors[] = 'Nama lengkap terlalu panjang.';
        }

        if ($phone === '') {
            $errors[] = 'Telepon wajib diisi.';
        } elseif (mb_strlen($phone) > 40) {
            $errors[] = 'Telepon terlalu panjang.';
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Email tidak valid.';
        }

        return [[
            'full_name' => $name,
            'phone' => $phone,
            'email' => $email,
        ], $errors];
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $columns
     * @param  array<string, int>  $residentsByEmail
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private function planInvoiceRow(array $row, array $columns, array $residentsByEmail): array
    {
        $errors = [];
        $email = strtolower($this->value($row, $columns, 'resident_email'));
        $period = $this->value($row, $columns, 'period');
        $amount = $this->parseAmount($this->value($row, $columns, 'amount'));

        $residentId = $residentsByEmail[$email] ?? null;

        if ($residentId === null) {
            $errors[] = 'Penghuni dengan email '.($email !== '' ? $email : '(kosong)').' belum ada di kos ini.';
        }

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) !== 1) {
            $errors[] = 'Periode harus berformat YYYY-MM.';
        }

        if ($amount === null) {
            $errors[] = 'Nominal harus berupa angka.';
        } elseif ($amount > 4294967295) {
            $errors[] = 'Nominal di luar batas.';
        }

        $status = null;

        if (isset($columns['status'])) {
            $rawStatus = $this->value($row, $columns, 'status');
            $status = $this->invoiceStatus($rawStatus);

            if ($status === null && $rawStatus !== '') {
                $errors[] = 'Status tagihan tidak dikenal.';
            }

            $status ??= InvoiceStatus::Unpaid->value;
        }

        $dueDate = null;

        if (isset($columns['due_date'])) {
            $rawDate = $this->value($row, $columns, 'due_date');

            if ($rawDate !== '') {
                $dueDate = $this->parseDate($rawDate);

                if ($dueDate === null) {
                    $errors[] = 'Jatuh tempo harus berformat YYYY-MM-DD.';
                }
            }
        }

        $description = isset($columns['description'])
            ? $this->value($row, $columns, 'description')
            : '';

        if ($description === '') {
            $description = 'Tagihan impor '.$period;
        }

        return [[
            'resident_id' => $residentId,
            'period' => $period,
            'amount' => $amount,
            'status' => $status,
            'due_date' => $dueDate,
            'description' => $description,
        ], $errors];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{created: int, updated: int}  $counts
     */
    private function applyRoom(Kost $kost, array $data, array &$counts): void
    {
        $room = Room::firstOrNew([
            'kost_id' => $kost->id,
            'code' => $data['code'],
        ]);

        $counts[$room->exists ? 'updated' : 'created']++;

        $room->price_monthly = $data['price_monthly'];

        if (! $room->exists) {
            $room->status = $data['status'] ?? RoomStatus::Available->value;
        } elseif ($data['status'] !== null) {
            $room->status = $data['status'];
        }

        if (array_key_exists('name', $data)) {
            $room->name = $data['name'];
        }

        if (array_key_exists('description', $data)) {
            $room->description = $data['description'];
        }

        $room->save();

        if (array_key_exists('facilities', $data)) {
            $room->facilities()->delete();

            foreach ($data['facilities'] as $name) {
                $room->facilities()->create(['name' => $name]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{created: int, updated: int}  $counts
     */
    private function applyResident(Kost $kost, array $data, array &$counts): void
    {
        $resident = Resident::query()
            ->where('kost_id', $kost->id)
            ->whereRaw('LOWER(email) = ?', [$data['email']])
            ->first();

        if ($resident === null) {
            $resident = new Resident(['kost_id' => $kost->id, 'email' => $data['email']]);
            $counts['created']++;
        } else {
            $counts['updated']++;
        }

        $resident->full_name = $data['full_name'];
        $resident->phone = $data['phone'];
        $resident->save();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{created: int, updated: int}  $counts
     */
    private function applyInvoice(Kost $kost, array $data, array &$counts): void
    {
        $invoice = Invoice::firstOrNew([
            'resident_id' => $data['resident_id'],
            'period' => $data['period'],
        ]);

        $isNew = ! $invoice->exists;

        $invoice->kost_id = $kost->id;

        if ($isNew) {
            $invoice->lease_id = null;
            $invoice->due_date = $data['due_date'] ?? now()->addDays(7)->toDateString();
            $invoice->status = $data['status'] ?? InvoiceStatus::Unpaid->value;
        } else {
            if ($data['due_date'] !== null) {
                $invoice->due_date = $data['due_date'];
            }

            if ($data['status'] !== null) {
                $invoice->status = $data['status'];
            }
        }

        $invoice->save();

        $item = $invoice->items()->firstOrNew([
            'kind' => InvoiceItemKind::Room->value,
            'description' => $data['description'],
        ]);
        $item->amount = $data['amount'];
        $item->save();

        $counts[$isNew ? 'created' : 'updated']++;
    }

    /**
     * @return array<string, int>
     */
    private function residentsByEmail(Kost $kost): array
    {
        return $kost->residents()
            ->get(['id', 'email'])
            ->mapWithKeys(fn (Resident $resident) => [strtolower($resident->email) => $resident->id])
            ->all();
    }

    private function normalizeHeader(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', trim($header)) ?? '';
        $header = strtolower($header);
        $header = preg_replace('/[^a-z0-9]+/', '_', $header) ?? '';

        return trim($header, '_');
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $columns
     */
    private function value(array $row, array $columns, string $key): string
    {
        if (! isset($columns[$key])) {
            return '';
        }

        return trim((string) ($row[$columns[$key]] ?? ''));
    }

    private function parseAmount(string $value): ?int
    {
        $clean = preg_replace('/rp|[\s.,]/i', '', $value);

        if ($clean === null || $clean === '' || preg_match('/^\d+$/', $clean) !== 1) {
            return null;
        }

        return (int) $clean;
    }

    private function roomStatus(string $value): ?string
    {
        return match (strtolower($value)) {
            '', 'available', 'kosong', 'tersedia' => RoomStatus::Available->value,
            'occupied', 'terisi', 'dihuni' => RoomStatus::Occupied->value,
            'booked', 'dipesan', 'booking' => RoomStatus::Booked->value,
            default => null,
        };
    }

    private function invoiceStatus(string $value): ?string
    {
        return match (strtolower($value)) {
            '', 'unpaid', 'belum_bayar', 'belum bayar' => InvoiceStatus::Unpaid->value,
            'pending_review', 'menunggu', 'menunggu_tinjauan' => InvoiceStatus::PendingReview->value,
            'paid', 'lunas' => InvoiceStatus::Paid->value,
            'rejected', 'ditolak' => InvoiceStatus::Rejected->value,
            default => null,
        };
    }

    private function parseDate(string $value): ?string
    {
        if (is_numeric($value) && (int) $value > 20000) {
            return Carbon::create(1899, 12, 30)->addDays((int) $value)->toDateString();
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
        } catch (Throwable) {
            return null;
        }

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date->toDateString();
    }
}
