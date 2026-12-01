<?php

namespace App\Modules\Catalog\Services\Import;

use InvalidArgumentException;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Turns an uploaded CSV / XLSX / SQL file into rows keyed by canonical column names.
 */
class ProductImportReader
{
    public const MAX_ROWS = 5000;

    public function __construct(private readonly SqlInsertParser $sqlParser) {}

    /**
     * @return list<array{line: int, data: array<string, string|null>}>
     */
    public function read(string $path, string $extension): array
    {
        $raw = match (strtolower($extension)) {
            'csv', 'txt' => $this->readCsv($path),
            'xlsx' => $this->readXlsx($path),
            'sql' => $this->readSql($path),
            default => throw new InvalidArgumentException('Format non pris en charge (CSV, XLSX ou SQL attendu).'),
        };

        return $this->canonicalize($raw);
    }

    /**
     * @return list<list<string|null>> first row = headers
     */
    private function readCsv(string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = (string) preg_replace('/^\xEF\xBB\xBF/', '', $content);

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = collect([';', ',', "\t"])->sortByDesc(fn (string $d) => substr_count($firstLine, $d))->first();

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $rows = [];
        while (($cells = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            $rows[] = $cells;
        }
        fclose($stream);

        return $rows;
    }

    /**
     * @return list<list<string|null>>
     */
    private function readXlsx(string $path): array
    {
        $reader = new XlsxReader;
        $reader->open($path);
        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map(fn ($cell) => $this->cellToString($cell), $row->toArray());

                    if (count($rows) > self::MAX_ROWS + 1) {
                        break 2;
                    }
                }

                break; // first sheet only
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    private function cellToString(mixed $cell): ?string
    {
        if ($cell === null || $cell === '') {
            return null;
        }

        if ($cell instanceof \DateTimeInterface) {
            return $cell->format('Y-m-d H:i:s');
        }

        if (is_bool($cell)) {
            return $cell ? '1' : '0';
        }

        if (is_float($cell) && floor($cell) === $cell) {
            return (string) (int) $cell;
        }

        return (string) $cell;
    }

    /**
     * @return list<list<string|null>>
     */
    private function readSql(string $path): array
    {
        $content = (string) preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($path));
        $assoc = $this->sqlParser->parse($content);

        if ($assoc === []) {
            return [];
        }

        $headers = array_keys($assoc[0]);
        $rows = [$headers];
        foreach ($assoc as $row) {
            $rows[] = array_map(fn ($header) => $row[$header] ?? null, $headers);
        }

        return $rows;
    }

    /**
     * @param  list<list<string|null>>  $raw
     * @return list<array{line: int, data: array<string, string|null>}>
     */
    private function canonicalize(array $raw): array
    {
        if ($raw === []) {
            throw new InvalidArgumentException('Le fichier est vide.');
        }

        $headers = array_shift($raw);
        $map = [];
        foreach ($headers as $index => $header) {
            $canonical = ImportColumns::canonical((string) $header);
            if ($canonical !== null && ! in_array($canonical, $map, true)) {
                $map[$index] = $canonical;
            }
        }

        if (! in_array('name', $map, true) && ! in_array('slug', $map, true)) {
            throw new InvalidArgumentException('Colonne « name » (nom du produit) introuvable dans la première ligne.');
        }

        $rows = [];
        foreach ($raw as $offset => $cells) {
            $data = [];
            foreach ($map as $index => $canonical) {
                $value = isset($cells[$index]) ? trim((string) $cells[$index]) : '';
                $data[$canonical] = $value === '' ? null : $value;
            }

            if (array_filter($data, fn ($value) => $value !== null) === []) {
                continue;
            }

            $rows[] = ['line' => $offset + 2, 'data' => $data];
        }

        if (count($rows) > self::MAX_ROWS) {
            throw new InvalidArgumentException('Fichier trop volumineux : '.self::MAX_ROWS.' lignes maximum par import.');
        }

        return $rows;
    }
}
