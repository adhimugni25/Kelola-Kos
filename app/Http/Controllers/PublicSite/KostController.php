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

        return view('public.home', ['kosts' => $kosts]);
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
