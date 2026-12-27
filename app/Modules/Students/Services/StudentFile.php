<?php

namespace App\Modules\Students\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV;
use OpenSpout\Reader\Exception\InvalidValueException;
use OpenSpout\Reader\XLSX;
use OpenSpout\Writer\XLSX as XLSXWriter;
use Throwable;
use ZipArchive;

/**
 * Reads student rows from an uploaded .xlsx or .csv file, and makes the
 * template for it.
 */
class StudentFile
{
    public const int MAX_ROWS = 1000;

    /** A small .xlsx can unpack to gigabytes, so stop at this size. */
    private const int MAX_UNPACKED_BYTES = 20 * 1024 * 1024;

    /** Reading takes time per tag, and memory per tag in one row. */
    private const int MAX_TAGS = 500_000;

    private const int MAX_TAGS_IN_ROW = 50_000;

    private const int MAX_CSV_COLUMNS = 1000;

    private const string TOO_MUCH = 'There is too much in this file. Copy only the student rows to a new file and try again.';

    /** Field => name in the template. */
    public const array COLUMNS = [
        'first_name' => 'First name',
        'last_name' => 'Last name',
        'birthdate' => 'Birthdate',
        'gender' => 'Gender',
        'guardian_name' => 'Guardian name',
        'guardian_phone' => 'Guardian phone',
        'address' => 'Address',
    ];

    /** Other names we accept, in lower case with only letters and digits. */
    private const array ALIASES = [
        'first_name' => ['givenname'],
        'last_name' => ['surname', 'familyname'],
        'birthdate' => ['birthday', 'dateofbirth', 'dob', 'bday'],
        'gender' => ['sex'],
        'guardian_name' => ['guardian', 'parentorguardian', 'parentguardian', 'parentname', 'parent'],
        'guardian_phone' => [
            'guardiansphone', 'guardianphonenumber', 'guardiancontactnumber', 'phone', 'phonenumber',
            'contactnumber', 'contactno', 'mobilenumber', 'mobileno', 'mobile', 'cellphonenumber', 'cellphone',
        ],
        'address' => ['homeaddress'],
    ];

    /**
     * The filled rows, by their row number in the spreadsheet, and the names of
     * the columns we do not use. A cell that shows an Excel error stays a Cell.
     *
     * @return array{rows: array<int, array<string, mixed>>, ignored: list<string>}
     */
    public function read(UploadedFile $file): array
    {
        $path = $file->getPathname();
        $reader = $this->reader($path, strtolower($file->getClientOriginalExtension()));

        try {
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                return $this->rows($sheet->getRowIterator());
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (InvalidValueException) {
            $this->fail('A date in this file is not possible in Excel. Look for a cell that shows #####, fix it and try again.');
        } catch (Throwable) {
            // Damaged files break the reader in many ways. Not logged, because
            // the message can hold what was in the cell.
        } finally {
            $reader->close();
        }

        $this->fail('We could not read this file. Open it in Excel, save it again as .xlsx and try again.');
    }

    /**
     * Send an empty .xlsx with the right columns to the browser.
     */
    public function writeTemplate(): void
    {
        $options = new XLSXWriter\Options;
        $options->setColumnWidthForRange(20, 1, count(self::COLUMNS));
        $writer = new XLSXWriter\Writer($options);
        $writer->openToFile('php://output');
        $writer->addRow(Row::fromValues(array_values(self::COLUMNS), (new Style)->setFontBold()));

        // As text, Excel keeps the first 0 of a phone number. The phone cell is
        // an empty text and not null, because the writer leaves out empty rows.
        $text = (new Style)->setFormat('@');
        $date = (new Style)->setFormat('yyyy-mm-dd');

        for ($row = 0; $row < self::MAX_ROWS; $row++) {
            $writer->addRow(new Row(array_map(fn (string $field): Cell => match ($field) {
                'birthdate' => new Cell\EmptyCell(null, $date),
                'guardian_phone' => new Cell\StringCell('', $text),
                default => new Cell\EmptyCell(null, null),
            }, array_keys(self::COLUMNS))));
        }

        $writer->close();
    }

    private function reader(string $path, string $extension): XLSX\Reader|CSV\Reader
    {
        $start = (string) file_get_contents($path, length: 4);

        if ($start === '') {
            $this->fail('This file is empty.');
        }

        if ($start === "PK\x03\x04") {
            $this->refuseHugeFile($path);
            $options = new XLSX\Options;
            // Blank rows are needed to report the right row numbers.
            $options->SHOULD_PRESERVE_EMPTY_ROWS = true;

            return new XLSX\Reader($options);
        }

        // Excel puts a file with a password in the same wrapper as an old .xls.
        if ($start === "\xD0\xCF\x11\xE0" && $extension !== 'xls') {
            $this->fail('This file has a password or is an old Excel file. Save it as .xlsx without a password and try again.');
        }

        if ($extension === 'xls' || $start === "\xD0\xCF\x11\xE0") {
            $this->fail('Old Excel files (.xls) do not work here. Open the file in Excel, save it as .xlsx and try again.');
        }

        if ($extension !== 'csv') {
            $this->fail('This is not an Excel (.xlsx) or CSV file.');
        }

        return new CSV\Reader($this->csvOptions($path));
    }

    /**
     * Count what really comes out: the sizes written in the file can be false.
     */
    private function refuseHugeFile(string $path): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            return; // The reader reports damaged files.
        }

        $bytes = 0;
        $tags = 0;
        $tagsInRow = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stream = $zip->getStreamIndex($index);

            while ($stream && ! feof($stream)) {
                $chunk = @fread($stream, 65536);

                if ($chunk === false || $chunk === '') {
                    break;
                }

                $bytes += strlen($chunk);
                $tags += substr_count($chunk, '<');

                if ($bytes > self::MAX_UNPACKED_BYTES || $tags > self::MAX_TAGS) {
                    $this->fail(self::TOO_MUCH);
                }

                // A new row, or a new text in the list of shared texts.
                foreach (preg_split('/<(?:row|si)\b/', $chunk) ?: [] as $part => $text) {
                    $tagsInRow = ($part === 0 ? $tagsInRow : 0) + substr_count($text, '<');

                    if ($tagsInRow > self::MAX_TAGS_IN_ROW) {
                        $this->fail(self::TOO_MUCH);
                    }
                }
            }
        }
    }

    private function csvOptions(string $path): CSV\Options
    {
        $options = new CSV\Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $delimiter = null;
        $file = fopen($path, 'r');

        while ($file && ($line = fgets($file)) !== false) {
            if (str_contains($line, "\0")) {
                $this->fail('We could not read this file. Save it as .xlsx or as CSV and try again.');
            }

            if (max(substr_count($line, ','), substr_count($line, ';')) > self::MAX_CSV_COLUMNS) {
                $this->fail(self::TOO_MUCH);
            }

            if ($delimiter === null && trim($line, "\xEF\xBB\xBF \t\r\n,;\"") !== '') {
                $delimiter = substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
            }

            // Excel's plain "CSV" is not UTF-8.
            if (! mb_check_encoding($line, 'UTF-8')) {
                $options->ENCODING = 'Windows-1252';
            }
        }

        $options->FIELD_DELIMITER = $delimiter ?? ',';

        return $options;
    }

    /**
     * @param  iterable<int, Row>  $sheet
     * @return array{rows: array<int, array<string, mixed>>, ignored: list<string>}
     */
    private function rows(iterable $sheet): array
    {
        $columns = null;
        $ignored = [];
        $rows = [];

        foreach ($sheet as $number => $row) {
            $cells = array_map($this->value(...), $row->getCells());

            if ($columns === null) {
                if ($this->isFilled($cells)) {
                    [$columns, $ignored] = $this->columns($cells);
                }

                continue;
            }

            $values = array_map(fn (int $index): mixed => $cells[$index] ?? null, $columns);

            if (! $this->isFilled($values)) {
                continue;
            }

            if (count($rows) === self::MAX_ROWS) {
                $this->fail(sprintf('This file has more than %d students. Split it into smaller files.', self::MAX_ROWS));
            }

            $rows[$number] = $values;
        }

        if ($columns === null) {
            $this->fail('This file is empty.');
        }

        if ($rows === []) {
            $this->fail('There are no students in this file. Only the first sheet is read.');
        }

        return ['rows' => $rows, 'ignored' => $ignored];
    }

    /**
     * @param  array<int, mixed>  $cells
     * @return array{array<string, int>, list<string>}
     */
    private function columns(array $cells): array
    {
        $titles = array_filter(array_map(
            fn (mixed $value): string => is_scalar($value) ? Str::squish((string) $value) : '',
            $cells,
        ), fn (string $title): bool => $title !== '');
        $names = array_map(
            fn (string $title): string => (string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($title)),
            $titles,
        );
        $columns = [];

        foreach (self::ALIASES as $field => $aliases) {
            foreach ([str_replace('_', '', $field), ...$aliases] as $name) {
                $index = array_search($name, $names, true);

                if ($index !== false) {
                    $columns[$field] = $index;
                    break;
                }
            }
        }

        $missing = array_diff_key(['first_name' => 'First name', 'last_name' => 'Last name'], $columns);

        if ($missing !== []) {
            $this->fail(sprintf(
                'We could not find the column "%s". The first row of the first sheet must hold the column names, like in the template.',
                implode('" and "', $missing),
            ));
        }

        $ignored = array_diff_key($titles, array_flip($columns));

        return [$columns, array_values(array_map(fn (string $title): string => Str::limit($title, 40), $ignored))];
    }

    private function value(Cell $cell): mixed
    {
        if (! $cell instanceof Cell\FormulaCell) {
            return $cell instanceof Cell\ErrorCell ? $cell : $cell->getValue();
        }

        $result = $cell->getComputedValue();

        // The reader gives null for a failed formula and 0.0 for one that was
        // never calculated. A real zero is an integer.
        return $result === null || $result === 0.0 ? new Cell\ErrorCell('', null) : $result;
    }

    /**
     * @param  array<mixed>  $values
     */
    private function isFilled(array $values): bool
    {
        return array_any($values, fn (mixed $value): bool => $value !== null
            && (! is_string($value) || Str::squish($value) !== ''));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
