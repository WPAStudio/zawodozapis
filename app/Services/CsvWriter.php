<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvWriter
{
    /** Prevents spreadsheet formula injection (CSV injection). */
    public static function cell(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /** @param iterable<array<int, mixed>> $rows */
    public static function download(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, array_map([self::class, 'cell'], $header), ';');
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'cell'], $row), ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
