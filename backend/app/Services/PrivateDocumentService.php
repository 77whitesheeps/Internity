<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared private file storage service for Student uploads and Supervisor reviews.
 * Stores PDFs outside `public/` under `storage/app/private/` with UUID filenames.
 */
class PrivateDocumentService
{
    private const DISK = 'local';

    /**
     * Store a validated PDF securely on the private disk.
     *
     * @return array{file_path: string, original_filename: string, mime_type: string, file_size: int}
     */
    public function storePdf(UploadedFile $file, string $directory): array
    {
        $safeFilename = Str::uuid()->toString().'.pdf';
        $path = $file->storeAs($directory, $safeFilename, self::DISK);

        return [
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/pdf',
            'file_size' => (int) $file->getSize(),
        ];
    }

    public function deleteIfExists(?string $path): void
    {
        if ($path && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function download(string $path, string $originalFilename, bool $inline = false): StreamedResponse
    {
        abort_unless(Storage::disk(self::DISK)->exists($path), 404, 'File not found.');

        $safeName = str_replace(['"', '\\', '/'], '_', $originalFilename);

        if ($inline) {
            return Storage::disk(self::DISK)->response($path, $safeName, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            ]);
        }

        return Storage::disk(self::DISK)->download($path, $safeName, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
