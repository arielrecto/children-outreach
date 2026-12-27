<?php

namespace App\Modules\Students\Services;

use App\Modules\Students\Http\Requests\StudentRequest;
use App\Modules\Students\Models\Student;
use DateTimeInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Normalizer;
use RuntimeException;
use UnexpectedValueException;

/**
 * Checks and saves the rows of an uploaded student file.
 *
 * @phpstan-type Row array<string, string|null>
 * @phpstan-type Skipped array{row: int, name: string, message: string}
 */
class StudentImport
{
    /** What Excel writes in a CSV file for a cell with an error. */
    private const array EXCEL_ERRORS = ['#N/A', '#REF!', '#NAME?', '#VALUE!', '#DIV/0!', '#NUM!', '#NULL!', '#SPILL!', '#CALC!'];

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{ready: int, sample: list<array{row: int, name: string, birthdate: string|null}>, duplicates: list<Skipped>, problems: list<Skipped>}
     */
    public function check(array $rows): array
    {
        [$valid, $problems] = $this->validate($rows);
        [$new, $duplicates] = $this->withoutDuplicates($valid);
        $sample = [];

        foreach (array_slice($new, 0, 5, true) as $number => $row) {
            $sample[] = ['row' => $number, 'name' => $this->name($row), 'birthdate' => $row['birthdate']];
        }

        return ['ready' => count($new), 'sample' => $sample, 'duplicates' => $duplicates, 'problems' => $problems];
    }

    /**
     * Add the new students: all of them, or none if something breaks.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{added: int, duplicates: list<Skipped>, problems: list<Skipped>}
     */
    public function save(array $rows): array
    {
        [$valid, $problems] = $this->validate($rows);

        try {
            return DB::transaction(function () use ($valid, $problems): array {
                // Checked in here, so two imports at once cannot add a child twice.
                [$new, $duplicates] = $this->withoutDuplicates($valid);

                foreach ($new as $row) {
                    Student::query()->create($row);
                }

                return ['added' => count($new), 'duplicates' => $duplicates, 'problems' => $problems];
            });
        } catch (QueryException $exception) {
            // The original message holds the child's details, so keep it out of the log.
            report(new RuntimeException("Student import failed with database error {$exception->getCode()}."));

            throw ValidationException::withMessages([
                'file' => 'Something went wrong and no students were added. Please try again.',
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{array<int, Row>, list<Skipped>}
     */
    private function validate(array $rows): array
    {
        $valid = [];
        $problems = [];
        $rules = StudentRequest::detailRules();
        $messages = [
            'required' => ':Attribute is missing.',
            'max' => ':Attribute is too long. The limit is :max characters.',
            'birthdate.before_or_equal' => 'Birthdate is in the future.',
            'birthdate.after' => 'Birthdate is too long ago.',
        ];
        $labels = array_map(strtolower(...), StudentFile::COLUMNS);

        foreach ($rows as $number => $cells) {
            $row = [];
            $errors = [];

            foreach (StudentFile::COLUMNS as $field => $label) {
                try {
                    $row[$field] = $this->field($field, $cells[$field] ?? null);
                } catch (UnexpectedValueException $exception) {
                    $row[$field] = null;
                    $errors[$field] = "{$label} {$exception->getMessage()}";
                }
            }

            $errors += array_map(
                fn (array $found): string => $found[0],
                Validator::make($row, $rules, $messages, $labels)->errors()->toArray(),
            );

            if ($errors === []) {
                $valid[$number] = $row;
            } else {
                $problems[] = $this->skipped($number, $row, implode(' ', $errors));
            }
        }

        return [$valid, $problems];
    }

    private function field(string $field, mixed $value): ?string
    {
        if ($field === 'birthdate' && $value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $text = $this->text($value);

        return $text === null ? null : match ($field) {
            'birthdate' => $this->birthdate($text),
            'gender' => $this->gender($text),
            'guardian_phone' => $this->phone($text),
            default => $text,
        };
    }

    private function text(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            throw new UnexpectedValueException('was changed to a date by Excel. Format the cell as text and type it again.');
        }

        $text = match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'TRUE' : 'FALSE',
            // Not "9.17E+9" or "9171234567.0".
            is_float($value) && floor($value) === $value => sprintf('%.0f', $value),
            is_scalar($value) => (string) $value,
            default => throw new UnexpectedValueException('has an error in Excel. Fix the cell.'),
        };

        // A Mac can write "ñ" as two characters. Use the same form everywhere.
        $text = Str::squish(Normalizer::normalize($text) ?: $text);

        if (in_array($text, self::EXCEL_ERRORS, true)) {
            throw new UnexpectedValueException('has an error in Excel. Fix the cell.');
        }

        return $text === '' ? null : $text;
    }

    private function birthdate(string $text): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text, $match) === 1) {
            [, $year, $month, $day] = $match;
        } elseif (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $text, $match) === 1) {
            [, $month, $day, $year] = $match;
        } else {
            throw new UnexpectedValueException(sprintf('"%s" is not clear. Write it like 2018-03-25 or 3/25/2018 (month first).', Str::limit($text, 30)));
        }

        if (! checkdate((int) $month, (int) $day, (int) $year)) {
            throw new UnexpectedValueException(sprintf('"%s" does not exist. Write it like 2018-03-25 or 3/25/2018 (month first).', $text));
        }

        return sprintf('%s-%02d-%02d', $year, $month, $day);
    }

    private function gender(string $text): string
    {
        return match (mb_strtolower($text)) {
            'male', 'm', 'boy' => 'male',
            'female', 'f', 'girl' => 'female',
            default => throw new UnexpectedValueException(sprintf('"%s" is not known. Use male or female.', Str::limit($text, 30))),
        };
    }

    private function phone(string $text): string
    {
        if (preg_match('/^\d+(\.\d+)?E\+?\d+$/i', $text) === 1) {
            throw new UnexpectedValueException('was shortened by Excel. Format the column as text and type the number again.');
        }

        $phone = (string) preg_replace('/^(\d+)\.0+$/', '$1', $text);

        // Excel drops the first 0 of 0917 123 4567 when it stores a number.
        return preg_match('/^9\d{9}$/', $phone) === 1 ? "0{$phone}" : $phone;
    }

    /**
     * Leave out children who are already in the system or earlier in the file.
     *
     * @param  array<int, Row>  $rows
     * @return array{array<int, Row>, list<Skipped>}
     */
    private function withoutDuplicates(array $rows): array
    {
        /** @var array<string, list<array{birthdate: string|null, row: int|null}>> $known */
        $known = [];

        foreach (Student::query()->toBase()->select(['first_name', 'last_name', 'birthdate'])->cursor() as $student) {
            $known[$this->key($student->first_name, $student->last_name)][] = [
                // Stored with a time.
                'birthdate' => $student->birthdate === null ? null : substr($student->birthdate, 0, 10),
                'row' => null,
            ];
        }

        $new = [];
        $duplicates = [];

        foreach ($rows as $number => $row) {
            $key = $this->key((string) $row['first_name'], (string) $row['last_name']);
            $birthdate = $row['birthdate'];
            $match = array_find($known[$key] ?? [], fn (array $other): bool => $other['birthdate'] === $birthdate)
                ?? array_find($known[$key] ?? [], fn (array $other): bool => $other['birthdate'] === null || $birthdate === null);

            if ($match === null) {
                $new[$number] = $row;
                $known[$key][] = ['birthdate' => $birthdate, 'row' => $number];

                continue;
            }

            $where = $match['row'] === null ? 'Already in the system' : "Same as row {$match['row']}";
            $duplicates[] = $this->skipped($number, $row, $birthdate !== null && $match['birthdate'] !== null
                ? "{$where}."
                : "{$where}, but a birthdate is missing. If this is another child, add them by hand.");
        }

        return [$new, $duplicates];
    }

    private function key(string $firstName, string $lastName): string
    {
        return implode('|', array_map(
            fn (string $name): string => mb_strtolower(Str::squish(Normalizer::normalize($name) ?: $name)),
            [$firstName, $lastName],
        ));
    }

    /**
     * @param  Row  $row
     * @return Skipped
     */
    private function skipped(int $number, array $row, string $message): array
    {
        return ['row' => $number, 'name' => $this->name($row), 'message' => $message];
    }

    /**
     * @param  Row  $row
     */
    private function name(array $row): string
    {
        return Str::limit(trim("{$row['first_name']} {$row['last_name']}"), 80);
    }
}
