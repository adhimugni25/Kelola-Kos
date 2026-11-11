<?php

namespace App\Services\Import;

use RuntimeException;
use SimpleXMLElement;
use Throwable;

class SpreadsheetReader
{
    /**
     * @return array<int, array<int, string>>
     */
    public function rows(string $path): array
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($extension) {
            'csv' => $this->csvRows($path),
            'xlsx' => $this->xlsxRows($path),
            default => throw new RuntimeException('Format file tidak didukung.'),
        };
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function csvRows(string $path): array
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('File CSV tidak bisa dibaca.');
        }

        $rows = [];

        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $row = array_map(fn ($value) => (string) ($value ?? ''), $row);

            if ($rows === [] && isset($row[0])) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]) ?? $row[0];
            }

            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function xlsxRows(string $path): array
    {
        $entries = ZipReader::read($path);
        $shared = $this->sharedStrings($entries);
        $sheetPath = $this->firstSheetPath($entries);

        if (! isset($entries[$sheetPath])) {
            throw new RuntimeException('Lembar kerja XLSX tidak ditemukan.');
        }

        $sheet = $this->root($entries[$sheetPath]);

        if (! isset($sheet->sheetData)) {
            return [];
        }

        $rows = [];

        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            $nextColumn = 0;

            foreach ($row->c as $cell) {
                $attributes = $cell->attributes();
                $reference = (string) ($attributes['r'] ?? '');
                $column = $reference !== '' ? $this->columnIndex($reference) : $nextColumn;
                $type = (string) ($attributes['t'] ?? '');

                $value = match ($type) {
                    's' => $shared[(int) (string) $cell->v] ?? '',
                    'inlineStr' => $this->inlineText($cell),
                    default => (string) $cell->v,
                };

                $cells[$column] = $value;
                $nextColumn = $column + 1;
            }

            if ($cells === []) {
                continue;
            }

            $max = max(array_keys($cells));
            $line = [];

            for ($column = 0; $column <= $max; $column++) {
                $line[] = $cells[$column] ?? '';
            }

            $rows[] = $line;
        }

        return $rows;
    }

    /**
     * @param  array<string, string>  $entries
     * @return array<int, string>
     */
    private function sharedStrings(array $entries): array
    {
        if (! isset($entries['xl/sharedStrings.xml'])) {
            return [];
        }

        $root = $this->root($entries['xl/sharedStrings.xml']);
        $strings = [];

        foreach ($root->si as $item) {
            $text = '';

            foreach ($item->t as $value) {
                $text .= (string) $value;
            }

            foreach ($item->r as $run) {
                foreach ($run->t as $value) {
                    $text .= (string) $value;
                }
            }

            $strings[] = $text;
        }

        return $strings;
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function firstSheetPath(array $entries): string
    {
        if (isset($entries['xl/workbook.xml'], $entries['xl/_rels/workbook.xml.rels'])) {
            try {
                $workbook = $this->root($entries['xl/workbook.xml']);
                $sheet = $workbook->sheets->sheet[0] ?? null;

                if ($sheet !== null) {
                    $attributes = $sheet->attributes(
                        'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
                    );
                    $relationId = (string) ($attributes['id'] ?? '');
                    $relations = $this->root($entries['xl/_rels/workbook.xml.rels']);

                    foreach ($relations->Relationship as $relation) {
                        if ((string) $relation['Id'] !== $relationId) {
                            continue;
                        }

                        $target = str_replace('\\', '/', (string) $relation['Target']);
                        $path = str_starts_with($target, '/')
                            ? ltrim($target, '/')
                            : 'xl/'.ltrim($target, '/');

                        if (isset($entries[$path])) {
                            return $path;
                        }
                    }
                }
            } catch (Throwable) {
                // Jatuh ke pencarian lembar pertama di bawah.
            }
        }

        $sheets = array_values(array_filter(
            array_keys($entries),
            fn (string $name) => preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name) === 1,
        ));

        if ($sheets === []) {
            throw new RuntimeException('Lembar kerja XLSX tidak ditemukan.');
        }

        natsort($sheets);

        return (string) reset($sheets);
    }

    private function root(string $xml): SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $element = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if ($element === false) {
            throw new RuntimeException('Isi XML XLSX tidak bisa dibaca.');
        }

        $namespaces = $element->getNamespaces(true);
        $default = $namespaces[''] ?? null;

        return $default ? $element->children($default) : $element;
    }

    private function inlineText(SimpleXMLElement $cell): string
    {
        $text = '';

        if (isset($cell->is)) {
            foreach ($cell->is->t as $value) {
                $text .= (string) $value;
            }

            foreach ($cell->is->r as $run) {
                foreach ($run->t as $value) {
                    $text .= (string) $value;
                }
            }
        }

        return $text;
    }

    private function columnIndex(string $reference): int
    {
        preg_match('/^([A-Z]+)/', strtoupper($reference), $matches);
        $letters = $matches[1] ?? 'A';
        $index = 0;

        for ($position = 0; $position < strlen($letters); $position++) {
            $index = ($index * 26) + (ord($letters[$position]) - 64);
        }

        return $index - 1;
    }
}
