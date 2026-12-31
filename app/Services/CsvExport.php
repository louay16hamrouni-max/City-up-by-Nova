<?php
declare(strict_types=1);

final class CsvExport
{
    public static function cell(mixed $value): string
    {
        $text = (string) $value;
        if ($text !== '' && strpbrk($text[0], "=+-@\t\r") !== false) {
            $text = "'" . $text;
        }
        return $text;
    }

    public static function send(string $filename, array $headers, iterable $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers, ';');
        foreach ($rows as $row) {
            fputcsv($out, array_map([self::class, 'cell'], $row), ';');
        }
        fclose($out);
        exit;
    }
}
