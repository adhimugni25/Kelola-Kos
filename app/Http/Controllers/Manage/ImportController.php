<?php

namespace App\Http\Controllers\Manage;

use App\Enums\ImportKind;
use App\Enums\ImportStatus;
use App\Http\Controllers\Controller;
use App\Models\Import;
use App\Models\Kost;
use App\Services\Import\KostImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ImportController extends Controller
{
    public function index(Request $request, Kost $kost): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        return view('manage.imports.index', [
            'kost' => $kost,
            'search' => $search,
            'status' => $status,
            'imports' => $kost->imports()->with('user')
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('original_name', 'like', "%{$search}%")
                        ->orWhere('kind', 'like', "%{$search}%");
                }))
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->latest()->paginate(20)->withQueryString(),
            'kinds' => ImportKind::cases(),
        ]);
    }

    public function store(Request $request, Kost $kost, KostImportService $importer): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::enum(ImportKind::class)],
            'file' => ['required', 'file', 'max:5120'],
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['csv', 'xlsx'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Hanya file CSV atau XLSX yang diterima.',
            ]);
        }

        $path = $file->storeAs(
            'imports/'.$kost->id,
            Str::uuid().'.'.$extension,
            'local',
        );

        $import = $kost->imports()->create([
            'user_id' => $request->user()->id,
            'kind' => $data['kind'],
            'original_name' => $file->getClientOriginalName(),
            'stored_path' => $path,
            'status' => ImportStatus::Uploaded,
        ]);

        $plan = $importer->plan($import->kind, Storage::disk('local')->path($path), $kost);

        if ($plan['errors'] !== []) {
            $import->update([
                'status' => ImportStatus::Failed,
                'error_note' => implode("\n", array_slice($plan['errors'], 0, 10)),
            ]);
        }

        return redirect()->route('manage.kosts.imports.show', [$kost, $import]);
    }

    public function show(Kost $kost, Import $import, KostImportService $importer): View
    {
        $this->ensureBelongs($kost, $import);

        $plan = $this->planFor($import, $kost, $importer);

        return view('manage.imports.show', [
            'kost' => $kost,
            'import' => $import,
            'plan' => $plan,
        ]);
    }

    public function confirm(Kost $kost, Import $import, KostImportService $importer): RedirectResponse
    {
        $this->ensureBelongs($kost, $import);

        $plan = $this->planFor($import, $kost, $importer);
        $show = redirect()->route('manage.kosts.imports.show', [$kost, $import]);

        if ($plan['errors'] !== []) {
            $import->update([
                'status' => ImportStatus::Failed,
                'error_note' => implode("\n", array_slice($plan['errors'], 0, 10)),
            ]);

            throw ValidationException::withMessages([
                'import' => 'Impor belum bisa disimpan. '.$plan['errors'][0],
            ]);
        }

        try {
            $counts = $importer->apply($import->kind, $plan, $kost);

            $import->update([
                'status' => ImportStatus::Processed,
                'error_note' => null,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            $import->update([
                'status' => ImportStatus::Failed,
                'error_note' => 'Impor gagal disimpan: '.$exception->getMessage(),
            ]);

            return $show->withErrors([
                'import' => 'Impor gagal disimpan. Tidak ada data yang diubah.',
            ]);
        }

        return redirect()
            ->route('manage.kosts.imports.index', $kost)
            ->with('status', sprintf(
                'Impor %s selesai: %d data baru, %d diperbarui.',
                strtolower($import->kind->label()),
                $counts['created'],
                $counts['updated'],
            ));
    }

    /**
     * @return array{labels: array<string, string>, rows: array<int, array{line: int, data: array<string, mixed>}>, errors: array<int, string>}
     */
    private function planFor(Import $import, Kost $kost, KostImportService $importer): array
    {
        if (! Storage::disk('local')->exists($import->stored_path)) {
            return [
                'labels' => [],
                'rows' => [],
                'errors' => ['File unggahan tidak ditemukan. Unggah ulang file.'],
            ];
        }

        return $importer->plan(
            $import->kind,
            Storage::disk('local')->path($import->stored_path),
            $kost,
        );
    }

    private function ensureBelongs(Kost $kost, Import $import): void
    {
        abort_unless($import->kost_id === $kost->id, 404);
    }
}
