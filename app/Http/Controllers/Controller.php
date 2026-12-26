<?php

namespace App\Http\Controllers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

abstract class Controller
{
    /**
     * Validate file signature for uploaded reports/task attachments and store privately on local disk.
     *
     * @param  list<string>  $allowedExtensions
     * @return array{0: string, 1: string}
     */
    protected function storeVerifiedUpload(UploadedFile $file, string $directory, array $allowedExtensions, string $field = 'file'): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 12);
        $valid = in_array($ext, $allowedExtensions, true) && match ($ext) {
            'pdf' => str_starts_with($head, '%PDF-'),
            'doc' => str_starts_with($head, hex2bin('d0cf11e0a1b11ae1')),
            'docx' => $this->isValidDocx($file->getRealPath()),
            'jpg', 'jpeg' => str_starts_with($head, "\xFF\xD8\xFF"),
            'png' => str_starts_with($head, "\x89PNG\r\n\x1A\n"),
            'gif' => str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a'),
            'webp' => strlen($head) >= 12 && substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP',
            default => false,
        };

        if (!$valid) {
            throw ValidationException::withMessages([
                $field => 'Please upload a valid ' . strtoupper(implode(', ', $allowedExtensions)) . ' file.',
            ]);
        }

        $path = $file->storeAs($directory, Str::uuid() . '.' . $ext, 'local');
        abort_unless($path, 500);

        return [$path, mb_substr($file->getClientOriginalName(), 0, 230)];
    }

    private function isValidDocx(string $realPath): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($realPath) !== true) {
            return false;
        }
        $ok = $zip->locateName('word/document.xml') !== false && $zip->locateName('[Content_Types].xml') !== false;
        $zip->close();

        return $ok;
    }
}
