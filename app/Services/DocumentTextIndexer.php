<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use ZipArchive;

class DocumentTextIndexer
{
    private const MAX_INDEX_BYTES = 2_000_000;

    public function extract(string $filename, string $storagePath): ?string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $disk = Storage::disk('documents');
        if (! $disk->exists($storagePath) || $disk->size($storagePath) > self::MAX_INDEX_BYTES) {
            return null;
        }

        if (in_array($extension, ['txt', 'csv', 'md', 'log', 'json'], true)) {
            $contents = $disk->get($storagePath);
            if (! mb_check_encoding($contents, 'UTF-8')) {
                $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
            }

            return mb_substr($contents, 0, self::MAX_INDEX_BYTES);
        }

        if ($extension === 'pdf') {
            $executable = (new ExecutableFinder)->find('pdftotext');
            if ($executable === null) {
                return null;
            }

            $outputPath = tempnam(sys_get_temp_dir(), 'document-text-');
            if ($outputPath === false) {
                return null;
            }
            try {
                $process = new Process([$executable, '-layout', $disk->path($storagePath), $outputPath]);
                $process->setTimeout(10);
                $process->run();
                if (! $process->isSuccessful() || filesize($outputPath) > self::MAX_INDEX_BYTES) {
                    return null;
                }

                $text = file_get_contents($outputPath);

                return $text === false ? null : $text;
            } finally {
                @unlink($outputPath);
            }
        }

        if ($extension !== 'docx' || ! class_exists(ZipArchive::class)) {
            return null;
        }

        $localPath = $disk->path($storagePath);
        $archive = new ZipArchive;
        if ($archive->open($localPath) !== true) {
            return null;
        }

        try {
            $entry = $archive->statName('word/document.xml');
            if ($entry === false || $entry['size'] > self::MAX_INDEX_BYTES) {
                return null;
            }
            $xml = $archive->getFromName('word/document.xml');
            if ($xml === false || strlen($xml) > self::MAX_INDEX_BYTES) {
                return null;
            }

            return mb_substr(html_entity_decode(strip_tags(str_replace(
                ['</w:p>', '</w:tr>', '</w:tc>', '<w:tab/>', '<w:br/>'],
                ["\n", "\n", "\t", "\t", "\n"],
                $xml
            )), ENT_QUOTES | ENT_XML1, 'UTF-8'), 0, self::MAX_INDEX_BYTES);
        } finally {
            $archive->close();
        }
    }
}
