<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Keeps incident pictures on the private disk (RG-INC-11).
 */
class AttachmentStore
{
    public const DISK = 'local';

    public function __construct(private readonly ImageStore $images) {}

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function attach(Incident $incident, array $files, User $user): void
    {
        foreach ($files as $file) {
            $path = $this->images->store($file, "incidents/{$incident->id}", self::DISK);

            $incident->attachments()->create([
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => Storage::disk(self::DISK)->size($path),
                'uploaded_by' => $user->id,
            ]);
        }
    }
}
