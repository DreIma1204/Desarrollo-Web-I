<?php

namespace App\Services;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class DocumentFileService
{
    private const MAX_ARCHIVE_ENTRIES = 2000;

    private const MAX_ARCHIVE_SIZE = 41943040;

    private const PREVIEW_TEXT_EXTENSIONS = [
        'txt', 'md', 'json', 'log', 'xml', 'yaml', 'yml', 'sql',
        'php', 'js', 'ts', 'css', 'html', 'htm', 'py', 'java', 'c', 'cpp', 'h',
    ];

    private const PREVIEW_FILE_MIME_TYPES = [
        'pdf' => 'application/pdf',
        'bmp' => 'image/bmp',
        'gif' => 'image/gif',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'csv' => 'text/csv',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    private const MAX_PREVIEW_LENGTH = 200000;

    public function preview(
        string $storagePath,
        string $filename,
        string $documentTitle,
        int $versionNumber,
        string $downloadUrl,
        string $backUrl,
        string $binaryUrl
    ): Response {
        $absolutePath = $this->absolutePath($storagePath);
        $detectedMimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($absolutePath) ?: 'application/octet-stream';
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mode = $this->previewMode($absolutePath, $extension, $detectedMimeType);
        $previewText = $mode === 'text' ? $this->readTextPreview($absolutePath) : null;

        return response()->view('documents.preview', [
            'backUrl' => $backUrl,
            'binaryUrl' => $binaryUrl,
            'detectedMimeType' => $detectedMimeType,
            'documentTitle' => $documentTitle,
            'downloadUrl' => $downloadUrl,
            'extension' => $extension,
            'filename' => $filename,
            'mode' => $mode,
            'previewText' => $previewText,
            'versionNumber' => $versionNumber,
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function previewFile(string $storagePath, string $filename): BinaryFileResponse
    {
        $absolutePath = $this->absolutePath($storagePath);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mimeType = self::PREVIEW_FILE_MIME_TYPES[$extension] ?? null;

        abort_unless($mimeType !== null, 415, 'Este formato no se sirve como contenido previo.');

        $detectedMimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($absolutePath) ?: 'application/octet-stream';
        if ($extension === 'pdf') {
            abort_unless($detectedMimeType === 'application/pdf', 415);
        } elseif ($extension === 'docx') {
            abort_unless($this->isValidDocx($absolutePath), 415);
        } elseif ($extension === 'xlsx') {
            abort_unless($this->isValidXlsx($absolutePath), 415);
        } elseif ($extension === 'xls') {
            abort_unless($this->isValidLegacyXls($absolutePath), 415);
        } else {
            abort_unless(
                in_array($extension, ['csv', 'bmp', 'gif', 'jpg', 'jpeg', 'png', 'webp'], true)
                    && ($extension === 'csv' || $detectedMimeType === $mimeType),
                415
            );
        }
        if ($extension === 'csv') {
            $mimeType .= '; charset='.$this->csvCharset($absolutePath);
        }

        $response = response()->file($absolutePath, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
        $response->setContentDisposition('inline', $filename);

        return $response;
    }

    public function download(string $storagePath, string $filename): BinaryFileResponse
    {
        return response()->download($this->absolutePath($storagePath), $filename, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function absolutePath(string $storagePath): string
    {
        abort_unless(
            preg_match('/\A[a-zA-Z0-9._-]+\z/', $storagePath) === 1 && ! str_contains($storagePath, '..'),
            404
        );

        $disk = Storage::disk('documents');
        abort_unless($disk->exists($storagePath), 404);

        $absolutePath = $disk->path($storagePath);
        abort_unless(is_file($absolutePath), 404);

        return $absolutePath;
    }

    private function previewMode(string $path, string $extension, string $detectedMimeType): string
    {
        if ($extension === 'pdf' && $detectedMimeType === 'application/pdf') {
            return 'pdf';
        }

        if (in_array($extension, ['bmp', 'gif', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            $expectedMimeType = self::PREVIEW_FILE_MIME_TYPES[$extension];

            return $detectedMimeType === $expectedMimeType ? 'image' : 'unsupported';
        }

        if ($extension === 'docx') {
            return $this->isValidDocx($path) ? 'docx' : 'unsupported';
        }

        if ($extension === 'csv') {
            return 'spreadsheet';
        }

        if ($extension === 'xlsx') {
            return $this->isValidXlsx($path) ? 'spreadsheet' : 'unsupported';
        }

        if ($extension === 'xls') {
            return $this->isValidLegacyXls($path) ? 'spreadsheet' : 'unsupported';
        }

        if (in_array($extension, self::PREVIEW_TEXT_EXTENSIONS, true)) {
            return 'text';
        }

        return 'unsupported';
    }

    private function readTextPreview(string $path): ?string
    {
        $contents = file_get_contents($path, false, null, 0, self::MAX_PREVIEW_LENGTH + 1);

        if ($contents === false) {
            return null;
        }

        if (strlen($contents) <= self::MAX_PREVIEW_LENGTH) {
            return $contents;
        }

        return substr($contents, 0, self::MAX_PREVIEW_LENGTH)."\n\n[Vista previa limitada por tamaño.]";
    }

    private function isValidDocx(string $path): bool
    {
        if (! class_exists(ZipArchive::class)) {
            return false;
        }

        $archive = new ZipArchive;
        if ($archive->open($path) !== true) {
            return false;
        }

        try {
            if ($archive->numFiles > self::MAX_ARCHIVE_ENTRIES || ! $this->archiveIsWithinSizeLimit($archive)) {
                return false;
            }

            $contentTypes = $archive->getFromName('[Content_Types].xml');

            return $contentTypes !== false
                && $archive->locateName('word/document.xml') !== false
                && str_contains(
                    $contentTypes,
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml'
                );
        } finally {
            $archive->close();
        }
    }

    private function isValidXlsx(string $path): bool
    {
        if (! class_exists(ZipArchive::class)) {
            return false;
        }

        $archive = new ZipArchive;
        if ($archive->open($path) !== true) {
            return false;
        }

        try {
            if ($archive->numFiles > self::MAX_ARCHIVE_ENTRIES || ! $this->archiveIsWithinSizeLimit($archive)) {
                return false;
            }

            $contentTypes = $archive->getFromName('[Content_Types].xml');

            return $contentTypes !== false
                && $archive->locateName('xl/workbook.xml') !== false
                && str_contains(
                    $contentTypes,
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml'
                );
        } finally {
            $archive->close();
        }
    }

    private function isValidLegacyXls(string $path): bool
    {
        return file_get_contents($path, false, null, 0, 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
    }

    private function csvCharset(string $path): string
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new \RuntimeException('No se pudo leer el archivo CSV para detectar su codificación.');
        }

        return mb_check_encoding($contents, 'UTF-8') ? 'UTF-8' : 'Windows-1252';
    }

    private function archiveIsWithinSizeLimit(ZipArchive $archive): bool
    {
        $totalSize = 0;
        for ($index = 0; $index < $archive->numFiles; $index++) {
            $entry = $archive->statIndex($index);
            if ($entry === false) {
                continue;
            }

            $totalSize += $entry['size'] ?? 0;
            if ($totalSize > self::MAX_ARCHIVE_SIZE) {
                return false;
            }
        }

        return true;
    }
}
