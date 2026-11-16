<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentPhotoController extends Controller
{
    public function show(Equipment $equipment): StreamedResponse
    {
        Gate::authorize('view', $equipment);

        abort_if($equipment->photo_path === null || ! Storage::disk('local')->exists($equipment->photo_path), 404);

        return Storage::disk('local')->response($equipment->photo_path, headers: [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
