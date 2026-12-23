<?php

namespace App\Support;

use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * An Excel (.xlsx) download: a bold heading row, then the rows. Written with OpenSpout, which
 * Filament already installs (filament/actions). Values are plain strings and numbers; money stays
 * in whole currency units as formatted text plus a separate minor-units column where it matters.
 */
final class Xlsx
{
    /**
     * @param  list<string>  $headings
     * @param  iterable<list<string|int|float|null>>  $rows
     */
    public static function download(string $filename, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            self::write('php://output', $headings, $rows);
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Write to a path (tests and downloads share this). */
    public static function write(string $path, array $headings, iterable $rows): void
    {
        $options = new Options;
        $options->setColumnWidthForRange(22, 1, max(1, count($headings)));
        $writer = new Writer($options);
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headings, (new Style)->setFontBold()->setBackgroundColor('E5E5EA')));
        foreach ($rows as $row) {
            // Strings are written as text cells: Excel shows "=…" or "+964…" as typed and never runs it.
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();
    }

    public static function filename(string ...$parts): string
    {
        return 'rivalo-'.collect($parts)->map(fn ($p) => Str::slug($p))->filter()->join('-').'-'.now()->format('Y-m-d').'.xlsx';
    }
}
