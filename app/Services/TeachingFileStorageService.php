<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TeachingFileStorageService
{
    /**
     * Allowed MIME extensions per TDD Section 10: jpg, png, jpeg, pdf, doc, docx, mp4, mp3.
     */
    public const ALLOWED_MIMES = 'jpg,png,jpeg,pdf,doc,docx,mp4,mp3';

    /**
     * Store an uploaded file on the private disk and return its metadata array.
     *
     * @return array{original_filename: string, file_path: string, mime_type: string, file_size: int}
     */
    public function store(UploadedFile $file, string $directory = 'teaching'): array
    {
        $path = $file->store($directory, 'private');

        return [
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType() ?: ($file->getMimeType() ?? 'application/octet-stream'),
            'file_size' => $file->getSize() ?: 0,
        ];
    }

    /**
     * Delete an existing file from the private disk if present.
     */
    public function delete(?string $filePath): void
    {
        if (! empty($filePath) && Storage::disk('private')->exists($filePath)) {
            Storage::disk('private')->delete($filePath);
        }
    }
}
