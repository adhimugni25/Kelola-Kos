<?php

namespace App\Http\Controllers\Resident;

use App\Enums\FieldType;
use App\Enums\LeaseStatus;
use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\Lease;
use App\Models\PaymentChannel;
use App\Models\PersonalService;
use App\Models\Resident;
use App\Models\Room;
use App\Services\InvoiceGenerator;
use App\Services\InvoiceMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function identity(Request $request, Kost $kost): View|RedirectResponse
    {
        $this->ensurePublic($kost);

        $resident = $this->residentFor($kost);

        if ($resident && $resident->leases()->whereIn('status', ['pending', 'active'])->exists()) {
            return redirect()
                ->route('resident.dashboard')
                ->with('status', 'Kamu sudah punya sewa berjalan di kos ini.');
        }

        $draft = $this->draft($kost);
        $roomId = $request->query('room');

        if ($request->has('room')) {
            $room = $this->availableRoom($kost, $roomId);

            if (! $room) {
                $this->clearRoomSelection($kost);

                return $this->redirectToRoomList($kost, 'Kamar yang dipilih sudah tidak tersedia.');
            }
        } else {
            if (empty($draft['room_id'])) {
                return $this->redirectToRoomList($kost, 'Pilih kamar dulu sebelum mengisi formulir.');
            }

            $room = $this->availableRoom($kost, $draft['room_id']);

            if (! $room) {
                $this->clearRoomSelection($kost);

                return $this->redirectToRoomList($kost, 'Kamar yang dipilih sudah tidak tersedia.');
            }
        }

        $draft = $this->selectRoom($draft, $room);
        $this->saveDraft($kost, $draft);

        return view('resident.booking.identity', [
            'kost' => $kost,
            'room' => $room,
            'fields' => $kost->fieldDefinitions()->orderBy('label')->get(),
            'identity' => $draft['identity'] ?? [
                'full_name' => $resident?->full_name ?? auth()->user()->name,
                'phone' => $resident?->phone,
                'email' => $resident?->email ?? auth()->user()->email,
                'fields' => [],
            ],
        ]);
    }

    public function storeIdentity(Request $request, Kost $kost): RedirectResponse
    {
        $this->ensurePublic($kost);

        $room = $this->availableRoom($kost, $request->input('room_id'));

        if (! $room) {
            $this->clearRoomSelection($kost);

            return $this->redirectToRoomList($kost, $request->has('room_id')
                ? 'Kamar yang dipilih sudah tidak tersedia.'
                : 'Pilih kamar dulu sebelum mengisi formulir.');
        }

        $draft = $this->selectRoom($this->draft($kost), $room);
        $this->saveDraft($kost, $draft);

        $identity = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $savedFields = $draft['identity']['fields'] ?? [];
        $identity['fields'] = [];

        foreach ($kost->fieldDefinitions()->get() as $field) {
            $key = 'fields.'.$field->id;
            $existing = $savedFields[$field->id] ?? null;

            if ($field->type === FieldType::File) {
                $rules = $existing
                    ? ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048']
                    : [
                        $field->is_required ? 'required' : 'nullable',
                        'file',
                        'mimes:jpg,jpeg,png,pdf',
                        'max:2048',
                    ];

                $request->validate([$key => $rules], [], [$key => strtolower($field->label)]);

                if ($request->hasFile($key)) {
                    $path = $request->file($key)->store('resident-files/'.$kost->id, 'local');

                    if ($existing) {
                        Storage::disk('local')->delete($existing);
                    }

                    $identity['fields'][$field->id] = $path;
                } elseif ($existing) {
                    $identity['fields'][$field->id] = $existing;
                }

                if ($field->is_required && empty($identity['fields'][$field->id])) {
                    throw ValidationException::withMessages([
                        $key => $field->label.' wajib diunggah.',
                    ]);
                }

                continue;
            }

            $data = $request->validate([
                $key => [$field->is_required ? 'required' : 'nullable', 'string', 'max:255'],
            ], [], [$key => strtolower($field->label)]);

            if (! empty($data[$key])) {
                $identity['fields'][$field->id] = $data[$key];
            }
        }

        $draft['identity'] = $identity;
        $this->saveDraft($kost, $draft);

        return redirect()->route('resident.book.services', $kost);
    }

    public function room(Kost $kost): RedirectResponse
    {
        $this->ensurePublic($kost);

        return redirect()->to(route('public.kosts.show', $kost).'#rooms');
    }

    public function services(Kost $kost): View|RedirectResponse
    {
        $this->ensurePublic($kost);

        $draft = $this->draft($kost);

        $room = $this->roomGuard($kost, $draft);

        if ($room instanceof RedirectResponse) {
            return $room;
        }

        return view('resident.booking.services', array_merge([
            'kost' => $kost,
            'services' => $kost->personalServices()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'selected' => $draft['service_ids'] ?? [],
        ], $this->summary($kost, $draft)));
    }

    public function storeServices(Request $request, Kost $kost): RedirectResponse
    {
        $this->ensurePublic($kost);

        $draft = $this->draft($kost);

        $room = $this->roomGuard($kost, $draft);

        if ($room instanceof RedirectResponse) {
            return $room;
        }

        $data = $request->validate([
            'services' => ['nullable', 'array'],
            'services.*' => [
                'integer',
                Rule::exists('personal_services', 'id')->where(
                    fn ($query) => $query
                        ->where('kost_id', $kost->id)
                        ->where('is_active', true),
                ),
            ],
        ]);

        $draft['service_ids'] = array_values(array_unique($data['services'] ?? []));
        $this->saveDraft($kost, $draft);

        return redirect()->route('resident.book.period', $kost);
    }

    public function period(Kost $kost): View|RedirectResponse
    {
        $this->ensurePublic($kost);

        $draft = $this->draft($kost);

        $room = $this->roomGuard($kost, $draft);

        if ($room instanceof RedirectResponse) {
            return $room;
        }

        if (! array_key_exists('service_ids', $draft)) {
            return redirect()->route('resident.book.services', $kost);
        }

        return view('resident.booking.period', array_merge([
            'kost' => $kost,
            'durationMonths' => $draft['duration_months'] ?? 1,
            'payMode' => $draft['pay_mode'] ?? 'monthly',
        ], $this->summary($kost, $draft)));
    }

    public function storePeriod(Request $request, Kost $kost): RedirectResponse
    {
        $this->ensurePublic($kost);

        $draft = $this->draft($kost);

        $room = $this->roomGuard($kost, $draft);

        if ($room instanceof RedirectResponse) {
            return $room;
        }

        if (! array_key_exists('service_ids', $draft)) {
            return redirect()->route('resident.book.services', $kost);
        }

        $data = $request->validate([
            'duration_months' => ['required', 'integer', 'min:1', 'max:24'],
            'pay_mode' => ['required', Rule::in(['monthly', 'upfront'])],
        ]);

        $draft['duration_months'] = (int) $data['duration_months'];
        $draft['pay_mode'] = $data['pay_mode'];
        $this->saveDraft($kost, $draft);

        return redirect()->route('resident.book.review', $kost);
    }

    public function review(Kost $kost): View|RedirectResponse
    {
        $this->ensurePublic($kost);

        $draft = $this->draft($kost);

        $room = $this->roomGuard($kost, $draft);

        if ($room instanceof RedirectResponse) {
            return $room;
        }

        if (empty($draft['duration_months']) || empty($draft['pay_mode'])) {
            return redirect()->route('resident.book.period', $kost);
        }

        $services = $kost->personalServices()
            ->whereIn('id', $draft['service_ids'] ?? [])
            ->where('is_active', true)
            ->get();

        $start = now()->startOfDay();
        $end = $start->copy()->addMonthsNoOverflow($draft['duration_months'])->subDay();

        return view('resident.booking.review', [
            'kost' => $kost,
            'room' => $room,
            'services' => $services,
            'durationMonths' => $draft['duration_months'],
            'payMode' => $draft['pay_mode'],
            'startDate' => $start,
            'endDate' => $end,
            'identity' => $draft['identity'],
            'fields' => $kost->fieldDefinitions()->get()->keyBy('id'),
            'estimate' => $this->estimate($room, $services, $draft['duration_months'], $draft['pay_mode']),
            'monthlyTotal' => $room->price_monthly + (int) $services->sum('price_monthly'),
        ]);
    }

    public function payment(Kost $kost): View|RedirectResponse
    {
        $this->ensurePublic($kost);
        $draft = $this->draft($kost);

        $room = $this->roomGuard($kost, $draft);

        if ($room instanceof RedirectResponse) {
            return $room;
        }

        if (empty($draft['duration_months']) || empty($draft['pay_mode'])) {
            return redirect()->route('resident.book.period', $kost);
        }

        $channels = PaymentChannel::query()
            ->where('kost_id', $kost->id)
            ->active()
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get()
            ->groupBy(fn (PaymentChannel $channel) => $channel->type->value);

        $services = $kost->personalServices()
            ->whereIn('id', $draft['service_ids'] ?? [])
            ->where('is_active', true)
            ->get();

        return view('resident.booking.payment', [
            'kost' => $kost,
            'channels' => $channels,
            'selectedChannelId' => $draft['payment_channel_id'] ?? null,
            'room' => $room,
            'monthlyTotal' => $room->price_monthly + (int) $services->sum('price_monthly'),
            'firstInvoiceEstimate' => $this->estimate($room, $services, $draft['duration_months'], $draft['pay_mode']),
        ]);
    }

    public function storePayment(Request $request, Kost $kost): RedirectResponse
    {
        $this->ensurePublic($kost);
        $draft = $this->draft($kost);

        $room = $this->roomGuard($kost, $draft);

        if ($room instanceof RedirectResponse) {
            return $room;
        }

        if (empty($draft['duration_months']) || empty($draft['pay_mode'])) {
            return redirect()->route('resident.book.period', $kost);
        }

        $data = $request->validate([
            'payment_channel_id' => [
                'required',
                'integer',
                Rule::exists('payment_channels', 'id')->where(
                    fn ($query) => $query->where('kost_id', $kost->id)->where('is_active', true),
                ),
            ],
        ]);

        $draft['payment_channel_id'] = (int) $data['payment_channel_id'];
        $this->saveDraft($kost, $draft);

        return redirect()->route('resident.book.confirmation', $kost);
    }

    public function confirmation(Kost $kost): View|RedirectResponse
    {
        $this->ensurePublic($kost);
        $draft = $this->draft($kost);

        $room = $this->roomGuard($kost, $draft);

        if ($room instanceof RedirectResponse) {
            return $room;
        }

        if (empty($draft['payment_channel_id'])) {
            return redirect()->route('resident.book.payment', $kost);
        }

        $channel = PaymentChannel::query()
            ->whereKey($draft['payment_channel_id'])
            ->where('kost_id', $kost->id)
            ->active()
            ->firstOrFail();

        $services = $kost->personalServices()
            ->whereIn('id', $draft['service_ids'] ?? [])
            ->where('is_active', true)
            ->get();

        return view('resident.booking.confirmation', [
            'kost' => $kost,
            'channel' => $channel,
            'room' => $room,
            'monthlyTotal' => $room->price_monthly + (int) $services->sum('price_monthly'),
            'firstInvoiceEstimate' => $this->estimate($room, $services, $draft['duration_months'], $draft['pay_mode']),
        ]);
    }

    public function confirm(Request $request, Kost $kost): RedirectResponse
    {
        $this->ensurePublic($kost);

        $draft = $this->draft($kost);

        $room = $this->roomGuard($kost, $draft);

        if ($room instanceof RedirectResponse) {
            return $room;
        }

        if (empty($draft['identity']) || empty($draft['duration_months'])) {
            return redirect()->route('resident.book.identity', $kost);
        }

        if (empty($draft['payment_channel_id'])) {
            return redirect()->route('resident.book.payment', $kost);
        }

        $user = $request->user();

        $resident = $this->residentFor($kost);

        if ($resident && $resident->leases()->whereIn('status', ['pending', 'active'])->exists()) {
            return redirect()
                ->route('resident.dashboard')
                ->with('status', 'Kamu sudah punya sewa berjalan di kos ini.');
        }

        $start = now()->startOfDay();
        $end = $start->copy()->addMonthsNoOverflow($draft['duration_months'])->subDay();

        $invoice = null;

        DB::transaction(function () use ($kost, $draft, $user, $start, $end, &$invoice): void {
            $channelExists = PaymentChannel::query()
                ->whereKey($draft['payment_channel_id'])
                ->where('kost_id', $kost->id)
                ->active()
                ->exists();

            if (! $channelExists) {
                throw ValidationException::withMessages([
                    'payment_channel_id' => 'Kanal pembayaran tidak tersedia untuk kos ini.',
                ]);
            }
            $room = Room::query()
                ->whereKey($draft['room_id'])
                ->where('kost_id', $kost->id)
                ->lockForUpdate()
                ->firstOrFail();

            $alreadyBooked = $room->leases()
                ->whereIn('status', [LeaseStatus::Pending->value, LeaseStatus::Active->value])
                ->exists();

            if ($room->status !== RoomStatus::Available || $alreadyBooked) {
                throw ValidationException::withMessages([
                    'room_id' => 'Kamar ini baru saja diambil. Pilih kamar lain.',
                ]);
            }

            $resident = Resident::updateOrCreate(
                ['kost_id' => $kost->id, 'user_id' => $user->id],
                [
                    'full_name' => $draft['identity']['full_name'],
                    'phone' => $draft['identity']['phone'],
                    'email' => $draft['identity']['email'],
                ],
            );

            foreach ($kost->fieldDefinitions()->get() as $field) {
                $value = $draft['identity']['fields'][$field->id] ?? null;

                if ($value === null || $value === '') {
                    if ($field->is_required) {
                        throw ValidationException::withMessages([
                            'fields.'.$field->id => $field->label.' wajib diisi.',
                        ]);
                    }

                    continue;
                }

                $resident->fieldValues()->updateOrCreate(
                    ['field_definition_id' => $field->id],
                    ['value' => $value],
                );
            }

            $lease = Lease::create([
                'kost_id' => $kost->id,
                'room_id' => $room->id,
                'resident_id' => $resident->id,
                'start_date' => $start,
                'end_date' => $end,
                'duration_months' => $draft['duration_months'],
                'pay_mode' => $draft['pay_mode'],
                'status' => LeaseStatus::Pending,
            ]);

            $services = $kost->personalServices()
                ->whereIn('id', $draft['service_ids'] ?? [])
                ->where('is_active', true)
                ->get();

            foreach ($services as $service) {
                $resident->subscriptions()->firstOrCreate([
                    'personal_service_id' => $service->id,
                    'start_month' => $start->copy()->startOfMonth(),
                ], [
                    'kost_id' => $kost->id,
                ]);
            }

            $invoice = app(InvoiceGenerator::class)->createForLease(
                $lease,
                $start->copy()->startOfMonth(),
                now()->addDays(7),
            );

            $room->update(['status' => RoomStatus::Booked]);
        });

        session()->forget('booking');

        try {
            app(InvoiceMailer::class)->send($invoice);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()
            ->route('resident.invoices.show', $invoice)
            ->with('status', 'Pesanan tersimpan. Bayar tagihan pertama untuk mengaktifkan sewa.');
    }

    private function ensurePublic(Kost $kost): void
    {
        abort_unless($kost->is_public, 404);
    }

    private function availableRoom(Kost $kost, mixed $roomId): ?Room
    {
        if (! is_int($roomId) && ! is_string($roomId)) {
            return null;
        }

        if (! ctype_digit((string) $roomId)) {
            return null;
        }

        return $kost->rooms()
            ->where('status', RoomStatus::Available->value)
            ->find((int) $roomId);
    }

    /**
     * @param  array<string, mixed>  $draft
     * @return array<string, mixed>
     */
    private function selectRoom(array $draft, Room $room): array
    {
        if (($draft['room_id'] ?? null) !== $room->id) {
            unset($draft['service_ids'], $draft['duration_months'], $draft['pay_mode'], $draft['payment_channel_id']);
        }

        $draft['room_id'] = $room->id;

        return $draft;
    }

    private function clearRoomSelection(Kost $kost): void
    {
        $draft = $this->draft($kost);
        unset($draft['room_id'], $draft['service_ids'], $draft['duration_months'], $draft['pay_mode'], $draft['payment_channel_id']);
        $this->saveDraft($kost, $draft);
    }

    private function redirectToRoomList(Kost $kost, string $message): RedirectResponse
    {
        return redirect()
            ->to(route('public.kosts.show', $kost).'#rooms')
            ->with('warning', $message);
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function roomGuard(Kost $kost, array $draft): Room|RedirectResponse
    {
        if (empty($draft['room_id'])) {
            return $this->redirectToRoomList($kost, 'Pilih kamar dulu sebelum mengisi formulir.');
        }

        $room = $this->availableRoom($kost, $draft['room_id']);

        if (! $room) {
            $this->clearRoomSelection($kost);

            return $this->redirectToRoomList($kost, 'Kamar ini baru saja diambil. Pilih kamar lain.');
        }

        return $room;
    }

    private function residentFor(Kost $kost): ?Resident
    {
        return Resident::query()
            ->where('kost_id', $kost->id)
            ->where('user_id', auth()->id())
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function draft(Kost $kost): array
    {
        $draft = session('booking', []);

        if (($draft['kost_id'] ?? null) !== $kost->id) {
            return ['kost_id' => $kost->id];
        }

        return $draft;
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function saveDraft(Kost $kost, array $draft): void
    {
        $draft['kost_id'] = $kost->id;

        session(['booking' => $draft]);
    }

    /**
     * @param  array<string, mixed>  $draft
     * @return array{room: Room, selectedServices: Collection<int, PersonalService>, monthlyTotal: int}
     */
    private function summary(Kost $kost, array $draft): array
    {
        $room = $kost->rooms()->findOrFail($draft['room_id']);
        $selectedServices = $kost->personalServices()
            ->whereIn('id', $draft['service_ids'] ?? [])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return [
            'room' => $room,
            'selectedServices' => $selectedServices,
            'monthlyTotal' => $room->price_monthly + (int) $selectedServices->sum('price_monthly'),
        ];
    }

    /**
     * @param  Collection<int, PersonalService>  $services
     */
    private function estimate(Room $room, $services, int $months, string $payMode): int
    {
        $roomTotal = $payMode === 'upfront'
            ? $room->price_monthly * $months
            : $room->price_monthly;

        return $roomTotal + (int) $services->sum('price_monthly');
    }
}
