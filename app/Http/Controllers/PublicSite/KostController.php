<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use Illuminate\View\View;

class KostController extends Controller
{
    public function index(): View
    {
        $kosts = Kost::query()
            ->where('is_public', true)
            ->withMin('rooms', 'price_monthly')
            ->withMax('rooms', 'price_monthly')
            ->withCount([
                'rooms as available_rooms_count' => fn ($query) => $query->where('status', 'available'),
            ])
            ->orderBy('name')
            ->get();

        $partnerLocations = Kost::query()
            ->where('is_public', true)
            ->whereBetween('latitude', [-11.5, 6.5])
            ->whereBetween('longitude', [94.5, 141.5])
            ->whereHas('subscriptions', fn ($query) => $query
                ->where('status', 'active')
                ->whereDate('starts_on', '<=', today())
                ->whereDate('ends_on', '>=', today()))
            ->orderBy('name')
            ->get(['slug', 'name', 'address', 'latitude', 'longitude'])
            ->map(fn (Kost $kost): array => [
                'name' => $kost->name,
                'address' => $kost->address,
                'latitude' => $kost->latitude,
                'longitude' => $kost->longitude,
                'url' => route('public.kosts.show', $kost),
            ]);

        return view('public.home', compact('kosts', 'partnerLocations'));
    }

    public function show(Kost $kost): View
    {
        abort_unless($kost->is_public, 404);

        $kost->load([
            'rooms' => fn ($query) => $query
                ->where('status', 'available')
                ->with('facilities')
                ->orderBy('code'),
            'sharedFacilities' => fn ($query) => $query->orderBy('name'),
            'personalServices' => fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('name'),
        ]);

        return view('public.kost', ['kost' => $kost]);
    }
}
