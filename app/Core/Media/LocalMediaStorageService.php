<?php

namespace App\Core\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class LocalMediaStorageService
{
    /**
     * Strict magic-byte MIME -> [IMAGETYPE_*, allowed file extensions].
     *
     * @var array<string, array{0: int, 1: list<string>}>
     */
    private const MIME_IMAGE_TYPE_MAP = [
        'image/jpeg' => [IMAGETYPE_JPEG, ['jpg', 'jpeg']],
        'image/png' => [IMAGETYPE_PNG, ['png']],
        'image/webp' => [IMAGETYPE_WEBP, ['webp']],
    ];

    private const DEFAULT_MAX_SIZE_KB = 2048;

    /**
     * Validate and store an uploaded raster image safely onto the local public disk.
     */
    public function storeImage(
        UploadedFile $file,
        string $directory = 'uploads',
        int $maxSizeKb = self::DEFAULT_MAX_SIZE_KB,
        string $errorField = 'cover_image',
    ): string {
        if ($maxSizeKb < 1) {
            throw new InvalidArgumentException('Batas ukuran file gambar minimal 1 KB.');
        }

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                $errorField => 'Berkas gambar gagal diunggah atau rusak.',
            ]);
        }

        if (($file->getSize() ?: 0) > $maxSizeKb * 1024) {
            throw ValidationException::withMessages([
                $errorField => "Ukuran gambar maksimal {$maxSizeKb} KB.",
            ]);
        }

        $mime = strtolower((string) ($file->getMimeType() ?? ''));
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $realPath = $file->getRealPath();
        $imageInfo = $realPath !== false ? @getimagesize($realPath) : false;
        $expectedSpec = self::MIME_IMAGE_TYPE_MAP[$mime] ?? null;

        $isValidImageBinary = is_array($imageInfo)
            && ($imageInfo[0] ?? 0) > 0
            && ($imageInfo[1] ?? 0) > 0
            && $expectedSpec !== null
            && ($imageInfo[2] ?? null) === $expectedSpec[0]
            && in_array($extension, $expectedSpec[1], true);

        if (! $isValidImageBinary) {
            throw ValidationException::withMessages([
                $errorField => 'Format file tidak valid. Unggah gambar bertipe JPG, JPEG, PNG, atau WEBP.',
            ]);
        }

        $safeDirectory = $this->sanitizeDirectory($directory);
        $filename = Str::lower((string) Str::ulid()).'.'.$extension;
        $storedPath = Storage::disk('public')->putFileAs($safeDirectory, $file, $filename);

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                $errorField => 'Gagal menyimpan berkas gambar ke penyimpanan lokal.',
            ]);
        }

        return $storedPath;
    }

    /**
     * Delete a stored file from the local public disk safely.
     */
    public function delete(?string $relativePath): bool
    {
        $normalized = $this->normalizeSafePath($relativePath);

        if ($normalized === null) {
            return false;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($normalized)) {
            return false;
        }

        return $disk->delete($normalized);
    }

    public function publicUrl(?string $relativePath): ?string
    {
        $normalized = $this->normalizeSafePath($relativePath);

        if ($normalized === null) {
            return null;
        }

        return '/storage/'.$normalized;
    }

    private function normalizeSafePath(?string $relativePath): ?string
    {
        if ($relativePath === null) {
            return null;
        }

        $decoded = rawurldecode($relativePath);

        if (str_contains($relativePath, "\0") || str_contains($decoded, "\0")) {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', trim($decoded)), '/');

        if ($normalized === '' || str_contains($normalized, '..')) {
            return null;
        }

        return $normalized;
    }

    private function sanitizeDirectory(string $directory): string
    {
        $cleaned = str_replace(["\0", '\\'], ['', '/'], $directory);
        $segments = [];

        foreach (explode('/', $cleaned) as $rawSegment) {
            $segment = trim($rawSegment);

            if ($segment === '' || $segment === '.' || $segment === '..') {
                continue;
            }

            $safeSegment = preg_replace('/[^A-Za-z0-9_-]/', '', $segment) ?? '';

            if ($safeSegment !== '') {
                $segments[] = $safeSegment;
            }
        }

        return $segments !== [] ? implode('/', $segments) : 'uploads';
    }
}
