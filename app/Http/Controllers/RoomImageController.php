<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class RoomImageController extends Controller
{
    public function __invoke(Room $room): Response
    {
        abort_unless($room->kost->is_public, 404);
        abort_unless($room->image_path && Storage::disk('local')->exists($room->image_path), 404);

        try {
            return response(Storage::disk('local')->get($room->image_path))
                ->header('Content-Type', Storage::disk('local')->mimeType($room->image_path) ?? 'application/octet-stream')
                ->header('Cache-Control', 'public, max-age=86400');
        } catch (FileNotFoundException) {
            abort(404);
        }
    }
}
