<?php

namespace App\Services\Factusol;

use App\Services\TemporaryFolder;
use DateTimeInterface;
use Generator;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Reads a client list exported from Factusol as XLSX. The export starts with a few
 * title lines (company, date, filters) before the column headings, so the heading row
 * is found by its labels ("Cód", "Nombre", "N.I.F."…).
 */
class ClientSpreadsheet
{
    /**
     * Client fields that can be filled from a column, with the headings Factusol uses.
     * "mobile" only fills the phone when the phone column is empty.
     *
     * @var array<string, list<string>>
     */
    public const FIELDS = [
        'factusol_code' => ['cód', 'cod', 'código', 'codigo', 'cód.', 'cód cliente', 'código cliente'],
        'name' => ['nombre', 'nombre/contacto', 'razón social', 'razon social', 'nombre fiscal', 'nombre comercial'],
        'tax_id' => ['n.i.f.', 'nif', 'n.i.f', 'cif', 'c.i.f.', 'nif/cif', 'dni'],
        'address' => ['dirección', 'direccion', 'domicilio'],
        'postal_code' => ['c.p.', 'cp', 'código postal', 'codigo postal', 'cód. postal'],
        'city' => ['población', 'poblacion', 'localidad', 'municipio'],
        'province' => ['provincia'],
        'phone' => ['teléfono', 'teléfonos', 'telefono', 'telefonos', 'tel.', 'tlf.'],
        'mobile' => ['móvil', 'movil', 'teléfono móvil'],
        'email' => ['e-mail', 'email', 'correo', 'correo electrónico', 'correo electronico'],
    ];

    /**
     * Rows searched for the heading row.
     */
    private const HEADER_SEARCH_ROWS = 25;

    /**
     * @var array<int, list<mixed>>|null
     */
    private ?array $rows = null;

    public function __construct(private readonly string $path) {}

    /**
     * The heading row: its number (1-based) and labels.
     *
     * @return array{row: int, columns: list<string>}|null
     */
    public function header(): ?array
    {
        $fallback = null;

        foreach ($this->rows() as $number => $cells) {
            if ($number > self::HEADER_SEARCH_ROWS) {
                break;
            }

            $labels = array_map(fn (mixed $value) => $this->text($value), $cells);
            $known = count(array_filter($labels, fn (string $label) => $this->fieldFor($label) !== null));

            if ($known >= 2) {
                return ['row' => $number, 'columns' => $labels];
            }

            if ($fallback === null && count(array_filter($labels, fn (string $label) => $label !== '')) >= 3) {
                $fallback = ['row' => $number, 'columns' => $labels];
            }
        }

        return $fallback;
    }

    /**
     * Column guessed for each field from the headings: field => column index.
     *
     * @param  list<string>  $columns
     * @return array<string, int>
     */
    public function suggestMapping(array $columns): array
    {
        $mapping = [];

        foreach ($columns as $index => $label) {
            $field = $this->fieldFor($label);

            if ($field !== null && ! isset($mapping[$field])) {
                $mapping[$field] = $index;
            }
        }

        return $mapping;
    }

    /**
     * Data rows after the heading, as text cells, keyed by their row number in the sheet.
     *
     * @return Generator<int, list<string>>
     */
    public function dataRows(int $headerRow): Generator
    {
        foreach ($this->rows() as $number => $cells) {
            if ($number <= $headerRow) {
                continue;
            }

            $values = array_map(fn (mixed $value) => $this->text($value), $cells);

            if (implode('', $values) === '') {
                continue;
            }

            yield $number => $values;
        }
    }

    /**
     * Every row of the first sheet, keyed by its row number. The file is read in one go
     * and closed straight away (a client list is small), so it is never left locked.
     *
     * @return array<int, list<mixed>>
     */
    private function rows(): array
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        // Empty rows are kept so row numbers in the report match the ones in Excel.
        $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true, tempFolder: TemporaryFolder::path()));
        $reader->open($this->path);
        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                // Factusol puts the whole list on the first sheet; the others are read
                // through but ignored, so no iterator is left open.
                if ($sheet->getIndex() !== 0) {
                    continue;
                }

                $number = 0;

                foreach ($sheet->getRowIterator() as $row) {
                    $rows[++$number] = array_values($row->toArray());
                }
            }
        } finally {
            $reader->close();
        }

        return $this->rows = $rows;
    }

    private function fieldFor(string $label): ?string
    {
        $normalized = Str::of($label)->lower()->squish()->toString();

        foreach (self::FIELDS as $field => $aliases) {
            if (in_array($normalized, $aliases, true)) {
                return $field;
            }
        }

        return null;
    }

    /**
     * Cell value as trimmed text. Codes come as numbers ("12", never "12.0").
     */
    private function text(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            is_float($value) && floor($value) === $value => (string) (int) $value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_bool($value) => $value ? '1' : '0',
            is_scalar($value) => Str::squish((string) $value),
            default => '',
        };
    }
}
