<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VehiclePhoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhotoController extends Controller
{
    /** Foto privat: hanya admin atau peminjam pesanan terkait yang dapat melihat. */
    public function show(VehiclePhoto $photo): StreamedResponse
    {
        $this->authorize('view', $photo);

        $disk = Storage::disk(config('asdrive.uploads.disk'));
        abort_unless($disk->exists($photo->path), 404);

        return $disk->response($photo->path, null, [
            'Content-Type' => $photo->mime,
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
