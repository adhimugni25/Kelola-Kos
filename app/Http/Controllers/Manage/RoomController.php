<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\Room;
use App\Support\RoomCodeRange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoomController extends Controller
{
    private const MAX_BULK_ROOMS = 300;

    public function index(Request $request, Kost $kost): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        return view('manage.rooms.index', [
            'kost' => $kost,
            'search' => $search,
            'status' => $status,
            'rooms' => $kost->rooms()->with('facilities')
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                }))
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->orderBy('code')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Kost $kost): View
    {
        return view('manage.rooms.form', ['kost' => $kost, 'room' => new Room]);
    }

    public function bulkCreate(Kost $kost): View
    {
        return view('manage.rooms.bulk-create', ['kost' => $kost]);
    }

    public function bulkStore(Request $request, Kost $kost): RedirectResponse
    {
        $validated = $request->validate([
            'groups' => ['required', 'array', 'min:1', 'max:30'],
            'groups.*.code_first' => ['required', 'string', 'max:40'],
            'groups.*.code_last' => ['required', 'string', 'max:40'],
            'groups.*.price_monthly' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'groups.*.status' => ['required', Rule::in(['available', 'occupied', 'booked'])],
            'groups.*.facilities' => ['nullable', 'string', 'max:2000'],
            'images' => ['nullable', 'array', 'max:300'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $rooms = [];
        foreach ($validated['groups'] as $groupIndex => $group) {
            $generatedCodes = RoomCodeRange::generate($group['code_first'], $group['code_last']);
            if ($generatedCodes === null) {
                $firstNumber = preg_match('/\d+/', $group['code_first'], $firstMatches) ? (int) $firstMatches[0] : null;
                $lastNumber = preg_match('/\d+/', $group['code_last'], $lastMatches) ? (int) $lastMatches[0] : null;
                if ($firstNumber !== null && $lastNumber !== null && $lastNumber - $firstNumber + 1 > self::MAX_BULK_ROOMS) {
                    throw ValidationException::withMessages(['groups' => 'Maksimal 300 kamar dapat dibuat dalam satu proses.']);
                }

                throw ValidationException::withMessages([
                    "groups.{$groupIndex}.code_last" => 'Kode akhir harus memiliki huruf yang sama dan nomor lebih besar dari kode pertama. Maksimal 300 kamar per kelompok.',
                ]);
            }

            $count = count($generatedCodes);
            if (count($rooms) + $count > self::MAX_BULK_ROOMS) {
                throw ValidationException::withMessages(['groups' => 'Maksimal 300 kamar dapat dibuat dalam satu proses.']);
            }

            foreach ($generatedCodes as $code) {
                if (isset($rooms[$code])) {
                    throw ValidationException::withMessages(['groups' => "Kode kamar {$code} muncul lebih dari sekali."]);
                }

                $rooms[$code] = ['group' => $group, 'image' => null];
            }
        }

        $codes = array_keys($rooms);
        $existingCodes = $kost->rooms()->whereIn('code', $codes)->pluck('code')->all();
        if ($existingCodes !== []) {
            throw ValidationException::withMessages(['groups' => 'Kode kamar sudah digunakan: '.implode(', ', $existingCodes).'.']);
        }

        foreach ($validated['images'] ?? [] as $image) {
            $code = pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME);
            if (! isset($rooms[$code]) || $rooms[$code]['image'] !== null) {
                throw ValidationException::withMessages(['images' => "Foto {$image->getClientOriginalName()} tidak memiliki pasangan kode kamar yang unik."]);
            }

            $rooms[$code]['image'] = $image;
        }

        $missingCodes = array_keys(array_filter($rooms, fn (array $room): bool => $room['image'] === null));
        if ($missingCodes !== []) {
            throw ValidationException::withMessages(['images' => 'Foto belum tersedia untuk kamar: '.implode(', ', $missingCodes).'.']);
        }

        $storedPaths = [];
        try {
            DB::transaction(function () use ($kost, $rooms, &$storedPaths): void {
                foreach ($rooms as $code => $roomData) {
                    $group = $roomData['group'];
                    $imagePath = $roomData['image']->store('room-images/'.$kost->id, 'local');
                    $storedPaths[] = $imagePath;
                    $room = $kost->rooms()->create([
                        'code' => $code,
                        'price_monthly' => $group['price_monthly'],
                        'status' => $group['status'],
                        'image_path' => $imagePath,
                    ]);
                    $this->syncFacilities($room, $group['facilities'] ?? null);
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        return redirect()->route('manage.kosts.rooms.index', $kost)->with('status', count($rooms).' kamar berhasil ditambahkan.');
    }

    public function store(Request $request, Kost $kost): RedirectResponse
    {
        $data = $this->validated($request, $kost);

        $data['image_path'] = $this->storeImage($request, $kost);

        $room = $kost->rooms()->create($data);
        $this->syncFacilities($room, $request->input('facilities'));

        return redirect()
            ->route('manage.kosts.rooms.index', $kost)
            ->with('status', "Kamar {$room->code} ditambahkan.");
    }

    public function edit(Kost $kost, Room $room): View
    {
        $this->ensureBelongs($kost, $room);
        $room->load('facilities');

        return view('manage.rooms.form', ['kost' => $kost, 'room' => $room]);
    }

    public function update(Request $request, Kost $kost, Room $room): RedirectResponse
    {
        $this->ensureBelongs($kost, $room);
        $data = $this->validated($request, $kost, $room);

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request, $kost);

            if ($room->image_path) {
                Storage::disk('local')->delete($room->image_path);
            }
        } elseif ($request->boolean('remove_image') && $room->image_path) {
            Storage::disk('local')->delete($room->image_path);
            $data['image_path'] = null;
        }

        $room->update($data);
        $this->syncFacilities($room, $request->input('facilities'));

        return redirect()
            ->route('manage.kosts.rooms.index', $kost)
            ->with('status', "Kamar {$room->code} diperbarui.");
    }

    public function destroy(Kost $kost, Room $room): RedirectResponse
    {
        $this->ensureBelongs($kost, $room);

        $hasActiveLease = $room->leases()->where('status', 'active')->exists();

        if ($hasActiveLease) {
            return back()->withErrors(['room' => 'Kamar masih punya sewa aktif, tidak bisa dihapus.']);
        }

        $room->delete();

        if ($room->image_path) {
            Storage::disk('local')->delete($room->image_path);
        }

        return redirect()
            ->route('manage.kosts.rooms.index', $kost)
            ->with('status', 'Kamar dihapus.');
    }

    private function ensureBelongs(Kost $kost, Room $room): void
    {
        abort_unless($room->kost_id === $kost->id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Kost $kost, ?Room $room = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('rooms', 'code')
                    ->where(fn ($query) => $query->where('kost_id', $kost->id))
                    ->ignore($room?->id),
            ],
            'name' => ['nullable', 'string', 'max:120'],
            'price_monthly' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'status' => ['required', Rule::in(['available', 'occupied', 'booked'])],
            'description' => ['nullable', 'string', 'max:2000'],
            'facilities' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
        ]);
    }

    private function storeImage(Request $request, Kost $kost): ?string
    {
        return $request->file('image')?->store('room-images/'.$kost->id, 'local');
    }

    private function syncFacilities(Room $room, ?string $text): void
    {
        $names = collect(preg_split('/\r\n|\r|\n/', $text ?? ''))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->unique()
            ->values();

        $room->facilities()->delete();

        foreach ($names as $name) {
            $room->facilities()->create(['name' => $name]);
        }
    }
}
