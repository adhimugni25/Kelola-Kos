<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\PersonalService;
use App\Models\SharedFacility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function index(Kost $kost): View
    {
        return view('manage.facilities.index', [
            'kost' => $kost,
            'facilities' => $kost->sharedFacilities()->orderBy('name')->get(),
            'services' => $kost->personalServices()->orderBy('name')->get(),
        ]);
    }

    public function storeShared(Request $request, Kost $kost): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $kost->sharedFacilities()->create($data);

        return redirect()
            ->route('manage.kosts.facilities.index', $kost)
            ->with('status', 'Fasilitas umum ditambahkan.');
    }

    public function updateShared(Request $request, Kost $kost, SharedFacility $facility): RedirectResponse
    {
        $this->ensureBelongs($kost, $facility->kost_id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $facility->update($data);

        return redirect()
            ->route('manage.kosts.facilities.index', $kost)
            ->with('status', 'Fasilitas umum diperbarui.');
    }

    public function destroyShared(Kost $kost, SharedFacility $facility): RedirectResponse
    {
        $this->ensureBelongs($kost, $facility->kost_id);

        $facility->delete();

        return redirect()
            ->route('manage.kosts.facilities.index', $kost)
            ->with('status', 'Fasilitas umum dihapus.');
    }

    public function storeService(Request $request, Kost $kost): RedirectResponse
    {
        $data = $this->validatedService($request);

        $kost->personalServices()->create($data);

        return redirect()
            ->route('manage.kosts.facilities.index', $kost)
            ->with('status', 'Layanan pribadi ditambahkan.');
    }

    public function updateService(Request $request, Kost $kost, PersonalService $service): RedirectResponse
    {
        $this->ensureBelongs($kost, $service->kost_id);

        $service->update($this->validatedService($request));

        return redirect()
            ->route('manage.kosts.facilities.index', $kost)
            ->with('status', 'Layanan pribadi diperbarui.');
    }

    public function destroyService(Kost $kost, PersonalService $service): RedirectResponse
    {
        $this->ensureBelongs($kost, $service->kost_id);

        if ($service->subscriptions()->exists()) {
            return back()->withErrors([
                'service' => 'Layanan sudah punya langganan, tidak bisa dihapus. Nonaktifkan saja.',
            ]);
        }

        $service->delete();

        return redirect()
            ->route('manage.kosts.facilities.index', $kost)
            ->with('status', 'Layanan pribadi dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedService(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price_monthly' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function ensureBelongs(Kost $kost, int $kostId): void
    {
        abort_unless($kostId === $kost->id, 404);
    }
}
