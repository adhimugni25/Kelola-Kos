<?php

namespace App\Http\Controllers\Resident;

use App\Enums\FieldType;
use App\Http\Controllers\Controller;
use App\Models\ResidentFieldValue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function show(ResidentFieldValue $fieldValue): StreamedResponse
    {
        $fieldValue->load('definition', 'resident');

        abort_unless($fieldValue->definition->type === FieldType::File, 404);

        $user = auth()->user();

        $allowed = $fieldValue->resident->user_id === $user->id
            || $user->kosts()->whereKey($fieldValue->resident->kost_id)->exists();

        abort_unless($allowed, 404);

        $path = $fieldValue->value;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $fieldValue->definition->key.'-'.$fieldValue->resident_id);
    }
}
