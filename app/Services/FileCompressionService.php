<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileCompressionService
{
    /**
     * Kompres file (gambar / PDF) sebelum disimpan ke storage.
     *
     * @param  UploadedFile  $file
     * @param  string        $directory  Contoh: "lpj-receipts/12"
     * @param  string        $disk       Default: "public"
     * @param  int           $maxWidth   Lebar maksimal gambar (px) agar tulisan nota tetap tajam
     * @param  int           $quality    Kualitas kompresi JPEG (1-100)
     * @return string                    Path file relatif di dalam disk
     */
    public static function compressAndStore(
        UploadedFile $file,
        string $directory,
        string $disk = 'public',
        int $maxWidth = 1400,
        int $quality = 75
    ): string {
        $directory = trim($directory, '/');
        $mime = strtolower((string) $file->getMimeType());
        $ext = strtolower($file->getClientOriginalExtension());

        // 1. Kompresi semua gambar (JPG, PNG, WEBP) menggunakan PHP GD
        if (str_starts_with($mime, 'image/') && extension_loaded('gd')) {
            $compressedPath = self::compressImage($file, $directory, $disk, $maxWidth, $quality);
            if ($compressedPath !== null) {
                return $compressedPath;
            }
        }

        // 2. Kompresi PDF jika Ghostscript tersedia di server
        if ($ext === 'pdf' || $mime === 'application/pdf') {
            $compressedPdf = self::compressPdf($file, $directory, $disk);
            if ($compressedPdf !== null) {
                return $compressedPdf;
            }
        }

        // 3. Fallback: simpan file asli jika format lain atau ekstensi tidak tersedia
        return $file->store($directory, $disk);
    }

    private static function compressImage(
        UploadedFile $file,
        string $directory,
        string $disk,
        int $maxWidth,
        int $quality
    ): ?string {
        $realPath = $file->getRealPath();
        if (!$realPath || !file_exists($realPath)) {
            return null;
        }

        $raw = @file_get_contents($realPath);
        if ($raw === false) {
            return null;
        }

        $source = @imagecreatefromstring($raw);
        if (!$source) {
            return null;
        }

        // Perbaiki orientasi foto kamera HP (EXIF Orientation) sebelum re-encode
        if (function_exists('exif_read_data') && in_array(strtolower((string) $file->getMimeType()), ['image/jpeg', 'image/jpg'], true)) {
            $exif = @exif_read_data($realPath);
            $orientation = $exif['Orientation'] ?? 1;
            $source = match ($orientation) {
                3       => imagerotate($source, 180, 0) ?: $source,
                6       => imagerotate($source, -90, 0) ?: $source,
                8       => imagerotate($source, 90, 0) ?: $source,
                default => $source,
            };
        }

        $origWidth = imagesx($source);
        $origHeight = imagesy($source);

        if ($origWidth > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = (int) round(($origHeight / $origWidth) * $newWidth);
        } else {
            $newWidth = $origWidth;
            $newHeight = $origHeight;
        }

        // Buat kanvas dengan latar belakang putih (mencegah PNG transparan berubah hitam)
        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);

        $tmpFile = tempnam(sys_get_temp_dir(), 'sipdana_img_');
        imagejpeg($canvas, $tmpFile, $quality);

        imagedestroy($source);
        imagedestroy($canvas);

        $filename = Str::random(40) . '.jpg';
        $targetPath = "{$directory}/{$filename}";

        $saved = Storage::disk($disk)->put($targetPath, file_get_contents($tmpFile));
        @unlink($tmpFile);

        return $saved ? $targetPath : null;
    }

    private static function compressPdf(UploadedFile $file, string $directory, string $disk): ?string
    {
        if (!function_exists('exec')) {
            return null;
        }

        $gsBinary = PHP_OS_FAMILY === 'Windows' ? 'gswin64c' : 'gs';
        @exec(PHP_OS_FAMILY === 'Windows' ? "where {$gsBinary} 2>NUL" : "which {$gsBinary} 2>/dev/null", $out, $code);

        if ($code !== 0) {
            return null;
        }

        $inputPath = $file->getRealPath();
        $tmpOutput = tempnam(sys_get_temp_dir(), 'sipdana_pdf_') . '.pdf';

        $cmd = sprintf(
            '%s -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook -dNOPAUSE -dQUIET -dBATCH -sOutputFile=%s %s',
            escapeshellcmd($gsBinary),
            escapeshellarg($tmpOutput),
            escapeshellarg($inputPath)
        );

        @exec($cmd, $gsOut, $gsCode);

        if ($gsCode !== 0 || !file_exists($tmpOutput) || filesize($tmpOutput) === 0) {
            @unlink($tmpOutput);
            return null;
        }

        // Pakai hasil kompresi hanya jika ukurannya benar-benar lebih kecil
        $finalContent = filesize($tmpOutput) < $file->getSize()
            ? file_get_contents($tmpOutput)
            : file_get_contents($inputPath);

        @unlink($tmpOutput);

        $filename = Str::random(40) . '.pdf';
        $targetPath = "{$directory}/{$filename}";

        $saved = Storage::disk($disk)->put($targetPath, $finalContent);

        return $saved ? $targetPath : null;
    }
}