<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a CSV download with plain PHP (fputcsv) — no packages needed.
 *
 *  - starts with a UTF-8 byte order mark, so Excel shows Bangla names, "—" and "৳" correctly
 *  - rows are written one at a time, so large tables never sit in memory
 *  - text that a spreadsheet would run as a formula (=, +, -, @) is prefixed with '
 *
 * Usage: return CsvExporter::download('assets', ['Asset Tag', ...], $rows);
 */
class CsvExporter
{
    /**
     * @param  list<string>  $headings
     * @param  iterable<array<int, mixed>>  $rows
     * @param  bool  $dated  Append today's date to the file name (exports yes, import templates no).
     */
    public static function download(string $baseName, array $headings, iterable $rows, bool $dated = true): StreamedResponse
    {
        $fileName = ($dated ? $baseName.'_'.now()->format('Y-m-d') : $baseName).'.csv';

        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headings, escape: '');

            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), $row), escape: '');
            }

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** One value as safe CSV text. */
    private static function cell(mixed $value): string
    {
        $text = match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'Yes' : 'No',
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $value,
        };

        // CSV injection guard: a cell like "=HYPERLINK(...)" must stay text, not become a formula.
        if ($text !== '' && ! is_numeric($text) && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }
}
