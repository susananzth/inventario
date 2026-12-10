<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Domain\Models\Variant;
use Illuminate\Support\Facades\DB;

/**
 * Importación de productos desde CSV con validación fila por fila.
 * Columnas: nombre, precio (obligatorias); categoria, costo, codigo_barras, sku (opcionales).
 * `analyze` no escribe nada: devuelve las filas válidas y los errores con su número de línea.
 */
final readonly class ImportProductsCsvAction
{
    public const int MAX_ROWS = 2000;

    public function __construct(private QuickCreateProductAction $create) {}

    /** @return array{valid: list<array{name: string, price: float, cost: float, category: ?string, barcode: ?string, sku: ?string}>, errors: list<array{line: int, message: string}>} */
    public function analyze(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return ['valid' => [], 'errors' => [['line' => 0, 'message' => 'No se pudo leer el archivo.']]];
        }

        $first = fgets($handle);
        $delimiter = $first !== false && substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter, '"', '');
        $columns = $header === false ? [] : array_map(fn ($h) => $this->normalize((string) $h), $header);
        $columns[0] = ltrim($columns[0] ?? '', "\u{FEFF}");

        foreach (['nombre', 'precio'] as $required) {
            if (! in_array($required, $columns, true)) {
                fclose($handle);

                return ['valid' => [], 'errors' => [['line' => 1, 'message' => "Falta la columna «{$required}»."]]];
            }
        }

        $valid = [];
        $errors = [];
        $seenSku = [];
        $seenBarcode = [];
        $line = 1;

        while (($raw = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;

            if ($raw === [null] || implode('', array_map(trim(...), $raw)) === '') {
                continue;
            }

            if (count($valid) + count($errors) >= self::MAX_ROWS) {
                $errors[] = ['line' => $line, 'message' => 'Máximo '.self::MAX_ROWS.' filas por archivo; el resto se ignoró.'];
                break;
            }

            $cells = array_slice(array_pad(array_map(trim(...), $raw), count($columns), ''), 0, count($columns));
            $row = array_combine($columns, $cells);
            $problem = $this->validate($row, $seenSku, $seenBarcode);

            if ($problem !== null) {
                $errors[] = ['line' => $line, 'message' => $problem];

                continue;
            }

            $sku = ($row['sku'] ?? '') !== '' ? $row['sku'] : null;
            $barcode = ($row['codigo_barras'] ?? '') !== '' ? $row['codigo_barras'] : null;
            $sku !== null && $seenSku[$sku] = true;
            $barcode !== null && $seenBarcode[$barcode] = true;

            $valid[] = [
                'name' => $row['nombre'],
                'price' => $this->number($row['precio']),
                'cost' => ($row['costo'] ?? '') !== '' ? $this->number($row['costo']) : 0.0,
                'category' => ($row['categoria'] ?? '') !== '' ? $row['categoria'] : null,
                'barcode' => $barcode,
                'sku' => $sku,
            ];
        }

        fclose($handle);

        return ['valid' => $valid, 'errors' => $errors];
    }

    /**
     * @param  list<array{name: string, price: float, cost: float, category: ?string, barcode: ?string, sku: ?string}>  $rows
     * @return int Productos creados.
     */
    public function import(array $rows): int
    {
        return DB::transaction(function () use ($rows): int {
            foreach ($rows as $row) {
                $this->create->execute($row['name'], $row['price'], $row['barcode'], $row['category'], $row['cost'], $row['sku']);
            }

            return count($rows);
        });
    }

    /** @param array<string, string> $row */
    private function validate(array $row, array $seenSku, array $seenBarcode): ?string
    {
        if (($row['nombre'] ?? '') === '') {
            return 'Falta el nombre.';
        }

        if (mb_strlen($row['nombre']) > 150) {
            return 'El nombre supera los 150 caracteres.';
        }

        if (($row['precio'] ?? '') === '' || ! is_numeric($this->number($row['precio'], false)) || $this->number($row['precio']) <= 0) {
            return 'El precio debe ser un número mayor que cero.';
        }

        if (($row['costo'] ?? '') !== '' && (! is_numeric($this->number($row['costo'], false)) || $this->number($row['costo']) < 0)) {
            return 'El costo debe ser un número igual o mayor que cero.';
        }

        $sku = $row['sku'] ?? '';
        if ($sku !== '' && (isset($seenSku[$sku]) || Variant::where('sku', $sku)->exists())) {
            return "El SKU {$sku} ya existe.";
        }

        $barcode = $row['codigo_barras'] ?? '';
        if ($barcode !== '' && (isset($seenBarcode[$barcode]) || Variant::where('barcode', $barcode)->exists())) {
            return "El código de barras {$barcode} ya existe.";
        }

        return null;
    }

    private function normalize(string $header): string
    {
        $header = mb_strtolower(trim($header));

        return strtr($header, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', ' ' => '_']);
    }

    /** Acepta «4,50» y «4.50». */
    private function number(string $value, bool $cast = true): float|string
    {
        $clean = str_replace(',', '.', trim($value));

        return $cast ? (float) $clean : $clean;
    }
}
