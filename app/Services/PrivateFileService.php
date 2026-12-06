<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileService
{
    /**
     * @return array{file_path: string, original_name: string, mime_type: string, file_size: int}
     */
    public function store(UploadedFile $file, string $directory): array
    {
        $disk = (string) config('sadaco.uploads.disk', 'local');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs(trim($directory, '/'), $filename, $disk);

        return [
            'file_path' => (string) $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => (string) ($file->getMimeType() ?? 'application/octet-stream'),
            'file_size' => (int) ($file->getSize() ?? 0),
        ];
    }

    public function download(string $path, string $downloadName): StreamedResponse
    {
        $disk = (string) config('sadaco.uploads.disk', 'local');
        abort_unless(Storage::disk($disk)->exists($path), 404, 'Document file not found.');

        return Storage::disk($disk)->download($path, $downloadName);
    }
}
