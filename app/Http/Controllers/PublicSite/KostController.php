<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\RoomFacility;
use Illuminate\Http\Request;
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

    public function show(Request $request, Kost $kost): View
    {
        abort_unless($kost->is_public, 404);

        $kost->load([
            'sharedFacilities' => fn ($query) => $query->orderBy('name'),
            'personalServices' => fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('name'),
        ]);

        $filters = [
            'q' => mb_substr($this->queryString($request, 'q'), 0, 80),
            'sort' => $this->queryString($request, 'sort', 'code'),
            'facility' => $this->queryString($request, 'facility'),
        ];

        $filters['sort'] = in_array($filters['sort'], ['code', 'price_asc', 'price_desc'], true)
            ? $filters['sort']
            : 'code';

        $availableQuery = $kost->rooms()->where('status', RoomStatus::Available->value);
        $availableRoomCount = (clone $availableQuery)->count();
        $lowestPrice = (clone $availableQuery)->min('price_monthly');

        $roomFacilityNames = RoomFacility::query()
            ->whereHas('room', fn ($query) => $query
                ->where('kost_id', $kost->id)
                ->where('status', RoomStatus::Available->value))
            ->distinct()
            ->orderBy('name')
            ->pluck('name');

        $filters['facility'] = $roomFacilityNames->contains($filters['facility'])
            ? $filters['facility']
            : '';

        $roomQuery = (clone $availableQuery)->with('facilities');

        if ($filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';
            $roomQuery->where(fn ($query) => $query
                ->where('code', 'like', $term)
                ->orWhere('name', 'like', $term));
        }

        if ($filters['facility'] !== '') {
            $roomQuery->whereHas('facilities', fn ($query) => $query->where('name', $filters['facility']));
        }

        match ($filters['sort']) {
            'price_asc' => $roomQuery->orderBy('price_monthly')->orderBy('code'),
            'price_desc' => $roomQuery->orderByDesc('price_monthly')->orderBy('code'),
            default => $roomQuery->orderBy('code'),
        };

        $rooms = $roomQuery->paginate(9)->withQueryString();

        return view('public.kost', compact(
            'kost',
            'rooms',
            'availableRoomCount',
            'lowestPrice',
            'roomFacilityNames',
            'filters',
        ));
    }

    private function queryString(Request $request, string $key, string $default = ''): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : $default;
    }
}
