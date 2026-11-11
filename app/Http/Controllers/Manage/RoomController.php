<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Kost $kost): View
    {
        return view('manage.rooms.index', [
            'kost' => $kost,
            'rooms' => $kost->rooms()->with('facilities')->orderBy('code')->get(),
        ]);
    }

    public function create(Kost $kost): View
    {
        return view('manage.rooms.form', ['kost' => $kost, 'room' => new Room()]);
    }

    public function store(Request $request, Kost $kost): RedirectResponse
    {
        $data = $this->validated($request, $kost);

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
        ]);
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
