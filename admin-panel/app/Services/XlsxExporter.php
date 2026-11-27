<?php

namespace App\Services;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Menulis berkas .xlsx ASLI (OOXML) secara streaming (hemat memori).
 * Semua teks ditulis sebagai sel string eksplisit, sehingga isi yang diawali "=" tidak
 * pernah dievaluasi sebagai rumus (aman dari injeksi rumus).
 */
class XlsxExporter
{
    /**
     * @param  array<int, string>  $headings
     * @param  iterable<array<int, mixed>>  $rows
     * @param  array<string, string>  $meta  pasangan label => nilai untuk lembar "Ringkasan"
     */
    public function write(string $path, string $sheetName, array $headings, iterable $rows, array $meta = []): int
    {
        $options = new Options;
        $options->DEFAULT_COLUMN_WIDTH = 18;
        $writer = new Writer($options);
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sheetName), 0, 31));
        $sheet->setColumnWidth(24, ...range(1, max(1, count($headings))));
        $sheet->setSheetView((new SheetView)->setFreezeRow(2)); // judul kolom tetap terlihat saat menggulir

        $headStyle = (new Style)->setFontBold()->setFontColor(Color::WHITE)->setBackgroundColor('E55600');
        $writer->addRow(new Row(array_map(fn ($h) => new Cell\StringCell((string) $h, $headStyle), $headings)));

        $count = 0;
        foreach ($rows as $row) {
            $writer->addRow(new Row(array_map([$this, 'cell'], array_values($row))));
            $count++;
        }

        if ($count > 0) {
            $sheet->setAutoFilter(new AutoFilter(0, 1, max(0, count($headings) - 1), $count + 1)); // tombol filter di tiap kolom
        }

        if ($meta) {
            $info = $writer->addNewSheetAndMakeItCurrent();
            $info->setName('Ringkasan');
            $info->setColumnWidth(28, 1);
            $info->setColumnWidth(60, 2);
            foreach ($meta + ['Jumlah baris' => (string) $count] as $label => $value) {
                $writer->addRow(new Row([new Cell\StringCell((string) $label, (new Style)->setFontBold()), new Cell\StringCell((string) $value, null)]));
            }
        }

        $writer->close();

        return $count;
    }

    private function cell(mixed $v): Cell
    {
        if ($v === null || $v === '') {
            return Cell\EmptyCell::fromValue('');
        }
        if (is_int($v) || is_float($v)) {
            return Cell\NumericCell::fromValue($v);
        }
        if (is_bool($v)) {
            return new Cell\StringCell($v ? 'Ya' : 'Tidak', null);
        }

        // Konstruktor langsung (bukan fromValue) agar teks berawalan "=" TIDAK diubah menjadi rumus.
        return new Cell\StringCell((string) $v, null);
    }
}
