<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Incident;
use App\Services\AttachmentStore;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function show(Incident $incident, Attachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $incident);
        abort_unless($attachment->attachable_type === $incident->getMorphClass() && $attachment->attachable_id === $incident->id, 404);
        abort_unless(Storage::disk(AttachmentStore::DISK)->exists($attachment->path), 404);

        return Storage::disk(AttachmentStore::DISK)->response($attachment->path, headers: ['Content-Type' => $attachment->mime_type]);
    }
}
