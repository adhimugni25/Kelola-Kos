<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\ResidentFieldDefinition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResidentFieldController extends Controller
{
    public function index(Request $request, Kost $kost): View
    {
        $search = trim((string) $request->query('search', ''));

        return view('manage.fields.index', [
            'kost' => $kost,
            'search' => $search,
            'fields' => $kost->fieldDefinitions()
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('key', 'like', "%{$search}%")
                        ->orWhere('label', 'like', "%{$search}%");
                }))
                ->orderBy('label')->paginate(20)->withQueryString(),
        ]);
    }

    public function store(Request $request, Kost $kost): RedirectResponse
    {
        $kost->fieldDefinitions()->create($this->validated($request, $kost));

        return redirect()
            ->route('manage.kosts.fields.index', $kost)
            ->with('status', 'Kolom form ditambahkan.');
    }

    public function update(Request $request, Kost $kost, ResidentFieldDefinition $field): RedirectResponse
    {
        $this->ensureBelongs($kost, $field->kost_id);

        $field->update($this->validated($request, $kost, $field));

        return redirect()
            ->route('manage.kosts.fields.index', $kost)
            ->with('status', 'Kolom form diperbarui.');
    }

    public function destroy(Kost $kost, ResidentFieldDefinition $field): RedirectResponse
    {
        $this->ensureBelongs($kost, $field->kost_id);

        if ($field->values()->exists()) {
            return back()->withErrors([
                'field' => 'Kolom sudah dipakai jawaban penghuni, tidak bisa dihapus.',
            ]);
        }

        $field->delete();

        return redirect()
            ->route('manage.kosts.fields.index', $kost)
            ->with('status', 'Kolom form dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Kost $kost, ?ResidentFieldDefinition $field = null): array
    {
        $data = $request->validate([
            'key' => [
                'required',
                'string',
                'alpha_dash',
                'max:40',
                Rule::unique('resident_field_definitions', 'key')
                    ->where(fn ($query) => $query->where('kost_id', $kost->id))
                    ->ignore($field?->id),
            ],
            'label' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['text', 'file'])],
        ]);

        $data['is_required'] = $request->boolean('is_required');

        return $data;
    }

    private function ensureBelongs(Kost $kost, int $kostId): void
    {
        abort_unless($kostId === $kost->id, 404);
    }
}
