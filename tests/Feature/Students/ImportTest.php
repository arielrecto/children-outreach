<?php

use App\Modules\Students\Models\Student;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

const HEADER = ['First name', 'Last name', 'Birthdate', 'Gender', 'Guardian name', 'Guardian phone', 'Address'];

function uploadOf(string $content, string $name): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

/** @param  list<list<mixed>>  $rows */
function xlsx(array $rows, string $name = 'students.xlsx'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'import-test');
    $writer = new Writer;
    $writer->openToFile($path);

    foreach ($rows as $row) {
        $writer->addRow(new Row(array_map(fn (mixed $value) => match (true) {
            $value instanceof Cell => $value,
            $value instanceof DateTimeInterface => Cell::fromValue($value, (new Style)->setFormat('m/d/yyyy')),
            default => Cell::fromValue($value),
        }, $row)));
    }

    $writer->close();
    $content = file_get_contents($path);
    unlink($path);

    return uploadOf($content, $name);
}

/** An .xlsx with this XML as its sheet, for what the writer cannot make. */
function rawXlsx(string $rows, array $extra = []): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'import-test');
    file_put_contents($path, xlsx([['x']])->getContent());
    $zip = new ZipArchive;
    $zip->open($path);
    $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
        .'<row r="1"><c r="A1" t="inlineStr"><is><t>First name</t></is></c><c r="B1" t="inlineStr"><is><t>Last name</t></is></c><c r="F1" t="inlineStr"><is><t>Phone</t></is></c></row>'
        .$rows.'</sheetData></worksheet>');

    foreach ($extra as $entry => $content) {
        $zip->addFromString($entry, $content);
    }

    $zip->close();
    $content = file_get_contents($path);
    unlink($path);

    return uploadOf($content, 'students.xlsx');
}

function csv(string $content): UploadedFile
{
    return uploadOf($content, 'students.csv');
}

function checkFile(UploadedFile $file): TestResponse
{
    return test()->postJson(route('students.import.check'), ['file' => $file]);
}

function importFile(UploadedFile $file): TestResponse
{
    return test()->postJson(route('students.import.store'), ['file' => $file]);
}

/** The message for one row that has only the given extra field. */
function problemWith(string $column, mixed $value): ?string
{
    return checkFile(xlsx([['First name', 'Last name', $column], ['Ana', 'Cruz', $value]]))
        ->assertOk()->json('problems.0.message');
}

beforeEach(fn () => $this->actingAs(userWithRole('teacher')));

test('teachers and admins can import, merchants cannot', function () {
    foreach (['teacher', 'admin'] as $index => $role) {
        $this->actingAs(userWithRole($role));
        $file = csv("First name,Last name\nChild{$index},Cruz");
        $this->get(route('students.import.create'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('students/pages/Import')->where('maxRows', 1000)->has('maxBytes'));
        $this->get(route('students.import.template'))->assertOk();
        checkFile($file)->assertOk();
        importFile($file)->assertOk()->assertJson(['added' => 1]);
    }

    $this->actingAs(userWithRole('merchant'));
    $this->get(route('students.import.create'))->assertForbidden();
    $this->get(route('students.import.template'))->assertForbidden();
    checkFile(csv("First name,Last name\nNo,One"))->assertForbidden();
    importFile(csv("First name,Last name\nNo,One"))->assertForbidden();
    expect(Student::count())->toBe(2);

    auth()->logout();
    $this->get(route('students.import.create'))->assertRedirect(route('login'));
    importFile(csv("First name,Last name\nNo,One"))->assertUnauthorized();
});

test('the template has the right columns, a text phone column and no students', function () {
    $content = $this->get(route('students.import.template'))->assertDownload('students-template.xlsx')->streamedContent();
    $path = tempnam(sys_get_temp_dir(), 'import-test');
    file_put_contents($path, $content);
    $reader = new Reader;
    $reader->open($path);
    $rows = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = array_filter($row->toArray());
        }
    }

    $reader->close();
    $zip = new ZipArchive;
    $zip->open($path);
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $styles = simplexml_load_string($zip->getFromName('xl/styles.xml'));
    unlink($path);

    expect(array_filter($rows))->toBe([HEADER])->and(preg_match('/<c r="F2" s="(\d+)"/', $sheet, $match))->toBe(1);
    $format = (string) $styles->cellXfs->xf[(int) $match[1]]['numFmtId'];
    $code = $format === '49' ? '@' : (string) collect($styles->xpath('//*[local-name()="numFmt"]'))
        ->first(fn ($item) => (string) $item['numFmtId'] === $format)['formatCode'];
    expect($code)->toBe('@');

    checkFile(uploadOf($content, 'students-template.xlsx'))->assertJsonValidationErrors(['file' => 'There are no students']);
});

test('a checked file is not saved, and importing it adds active students', function () {
    $file = xlsx([
        HEADER,
        ['Ana', 'Cruz', new DateTimeImmutable('2018-03-25'), 'Girl', 'Maria Cruz', '09171234567', '12 Mabini St'],
        ['Ben', 'Peña', '2017-01-05', 'm', '', 9171234567, null],
        ['', 'Reyes'],
    ]);

    checkFile($file)->assertOk()->assertJson([
        'ready' => 2,
        'sample' => [['row' => 2, 'name' => 'Ana Cruz', 'birthdate' => '2018-03-25'], ['row' => 3]],
        'duplicates' => [],
        'problems' => [['row' => 4, 'name' => 'Reyes', 'message' => 'First name is missing.']],
        'ignored' => [],
    ]);
    expect(Student::count())->toBe(0);

    importFile($file)->assertOk()->assertJson(['added' => 2])->assertJsonCount(1, 'problems');
    [$ana, $ben] = Student::orderBy('id')->get();
    expect($ana->only('first_name', 'gender', 'guardian_name', 'guardian_phone', 'address', 'is_active'))->toBe([
        'first_name' => 'Ana', 'gender' => 'female', 'guardian_name' => 'Maria Cruz', 'guardian_phone' => '09171234567',
        'address' => '12 Mabini St', 'is_active' => true,
    ])
        ->and($ana->birthdate->toDateString())->toBe('2018-03-25')
        ->and($ana->student_number)->toMatch('/^COS-\d{4}-\d{5}$/')
        ->and($ben->last_name)->toBe('Peña')
        ->and($ben->guardian_phone)->toBe('09171234567')
        ->and($ben->guardian_name)->toBeNull()
        ->and($ben->qr_token)->toHaveLength(32)->not->toBe($ana->qr_token);
});

test('columns are found by similar names in any order', function () {
    importFile(xlsx([
        ['No.', 'CONTACT_NUMBER', 'surname', ' first  NAME ', 'Date of Birth', 'Shirt size'],
        [1, '0917 123 4567', 'Cruz', 'Ana', '3/4/2018', 'S'],
        [2, null, null, null, null, null],
    ]))->assertOk()->assertJson(['added' => 1, 'problems' => [], 'ignored' => ['No.', 'Shirt size']]);

    $ana = Student::sole();
    expect($ana->full_name)->toBe('Ana Cruz')
        ->and($ana->guardian_phone)->toBe('0917 123 4567')
        ->and($ana->birthdate->toDateString())->toBe('2018-03-04');
});

test('a missing name column is explained', function () {
    checkFile(xlsx([['Name', 'Gender'], ['Ana Cruz', 'f']]))->assertJsonValidationErrors(['file' => '"First name" and "Last name"']);
    checkFile(csv("First name\nAna"))->assertJsonValidationErrors(['file' => 'the column "Last name"']);
});

test('blank rows are skipped and row numbers match the spreadsheet', function () {
    $cell = fn (string $ref, string $text) => "<c r=\"{$ref}\" t=\"inlineStr\"><is><t>{$text}</t></is></c>";

    checkFile(rawXlsx('<row r="3">'.$cell('A3', 'Ana').'</row><row r="5">'.$cell('A5', ' ').'</row><row r="90">'.$cell('B90', 'Cruz').'</row>'))
        ->assertJson(['ready' => 0])->assertJsonPath('problems.*.row', [3, 90]);
    checkFile(csv("First name,Last name\n\n , \nAna,\n\n,Cruz\n"))->assertJsonPath('problems.*.row', [4, 6]);
});

test('only the first sheet is used', function () {
    $path = tempnam(sys_get_temp_dir(), 'import-test');
    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRows([Row::fromValues(['First name', 'Last name']), Row::fromValues(['Ana', 'Cruz'])]);
    $writer->addNewSheetAndMakeItCurrent();
    $writer->addRows([Row::fromValues(['First name', 'Last name']), Row::fromValues(['Ben', 'Cruz'])]);
    $writer->close();
    $file = uploadOf(file_get_contents($path), 'students.xlsx');
    unlink($path);

    importFile($file)->assertJson(['added' => 1]);
    expect(Student::sole()->first_name)->toBe('Ana');
});

test('every kind of cell is read without a crash', function () {
    expect(problemWith('Address', new Cell\ErrorCell('#REF!', null)))->toBe('Address has an error in Excel. Fix the cell.')
        ->and(problemWith('Address', '#N/A'))->toContain('error in Excel')
        ->and(problemWith('Address', Cell::fromValue('=1+1')))->toContain('error in Excel')
        ->and(problemWith('Address', new DateTimeImmutable('2026-05-12')))->toContain('changed to a date')
        ->and(problemWith('Address', Cell::fromValue(new DateInterval('PT5H'), (new Style)->setFormat('[h]:mm'))))->toContain('error in Excel')
        ->and(problemWith('Address', 12.5))->toBeNull()
        ->and(problemWith('Birthdate', true))->toContain('"TRUE" is not clear')
        ->and(problemWith('Gender', 1))->toContain('"1" is not known');

    // Formulas with their saved result, and a name that Excel took for a boolean.
    importFile(rawXlsx('<row r="2"><c r="A2" t="str"><f>UPPER("ana")</f><v>ANA</v></c><c r="B2" t="b"><v>1</v></c><c r="F2"><f>1*9171234567</f><v>9171234567</v></c></row>'))
        ->assertJson(['added' => 1]);
    expect(Student::sole()->only('first_name', 'last_name', 'guardian_phone'))
        ->toBe(['first_name' => 'ANA', 'last_name' => 'TRUE', 'guardian_phone' => '09171234567']);
});

test('phone numbers survive excel', function (mixed $phone, string $saved) {
    importFile(xlsx([['First name', 'Last name', 'Phone'], ['Ana', 'Cruz', $phone]]))->assertJson(['added' => 1]);
    expect(Student::sole()->guardian_phone)->toBe($saved);
})->with([
    [9171234567, '09171234567'],
    [9171234567.0, '09171234567'],
    ['9171234567.0', '09171234567'],
    [639171234567, '639171234567'],
    ['+63 917 123 4567', '+63 917 123 4567'],
    ['09171234567', '09171234567'],
    [88123456, '88123456'],
]);

test('a phone number that lost digits is a problem', function () {
    expect(problemWith('Phone', '9.17E+09'))->toContain('shortened by Excel');
});

test('birthdates are never guessed', function (string $birthdate, string $problem) {
    expect(problemWith('Birthdate', $birthdate))->toContain($problem);
})->with([
    ['2/31/2018', 'does not exist'],
    ['25/3/2018', 'does not exist'],
    ['2018-02-30', 'does not exist'],
    ['3/25/18', 'not clear'],
    ['March 25, 2018', 'not clear'],
    ['25-03-2018', 'not clear'],
    ['43184', 'not clear'],
    ['2999-01-01', 'in the future'],
    ['1850-01-01', 'too long ago'],
]);

test('rows follow the rules of the student form', function () {
    expect(problemWith('Address', str_repeat('a', 256)))->toBe('Address is too long. The limit is 255 characters.')
        ->and(problemWith('Phone', str_repeat('1', 51)))->toContain('too long')
        ->and(problemWith('Gender', 'x'))->toContain('Use male or female');
});

test('csv files work in every form excel saves them', function (string $content) {
    importFile(csv($content))->assertOk()->assertJson(['added' => 1]);
    expect(Student::sole()->only('full_name', 'guardian_phone', 'address'))
        ->toBe(['full_name' => 'Niño Peña', 'guardian_phone' => '09171234567', 'address' => 'Lot 1, Tondo']);
})->with([
    'utf-8' => "First name,Last name,Phone,Address\nNiño,Peña,09171234567,\"Lot 1, Tondo\"\n",
    'utf-8 with bom' => "\xEF\xBB\xBFFirst name,Last name,Phone,Address\r\nNiño,Peña,9171234567,\"Lot 1, Tondo\"\r\n",
    'semicolons' => "First name;Last name;Phone;Address\r\nNiño;Peña;09171234567;Lot 1, Tondo\r\n",
    'windows-1252' => "First name,Last name,Phone,Address\r\nNi\xF1o,Pe\xF1a,09171234567,\"Lot 1, Tondo\"\r\n",
    'decomposed letters' => "First name,Last name,Phone,Address\nNin\u{303}o,Pen\u{303}a,09171234567,\"Lot 1, Tondo\"\n",
]);

test('importing the same file twice adds nobody', function () {
    $file = csv("First name,Last name,Birthdate\nAna,Cruz,2018-03-25\nBen,Cruz,\n");
    importFile($file)->assertJson(['added' => 2]);
    checkFile($file)->assertJson(['ready' => 0, 'sample' => []])->assertJsonPath('duplicates.*.row', [2, 3]);
    importFile($file)->assertJson(['added' => 0])->assertJsonCount(2, 'duplicates');
    expect(Student::count())->toBe(2);
});

test('duplicates are found in the system and in the file', function () {
    Student::factory()->create(['first_name' => 'Ana  Marie', 'last_name' => 'PEÑA', 'birthdate' => '2018-03-25', 'is_active' => false]);
    Student::factory()->create(['first_name' => 'Ben', 'last_name' => 'Cruz', 'birthdate' => null]);

    $response = checkFile(csv(implode("\n", [
        'First name,Last name,Birthdate',
        ' ana marie ,Peña,3/25/2018',
        'Ana Marie,Peña,2019-03-25',
        'Ana Marie,Peña,',
        'Ben,Cruz,2018-01-01',
        'Carla,Reyes,2018-01-01',
        'CARLA,reyes,2018-01-01',
        'Carla,Reyes,2018-01-02',
    ])))->assertJson(['ready' => 3, 'problems' => []]);

    expect(array_column($response->json('duplicates'), 'message', 'row'))->toBe([
        2 => 'Already in the system.',
        4 => 'Already in the system, but a birthdate is missing. If this is another child, add them by hand.',
        5 => 'Already in the system, but a birthdate is missing. If this is another child, add them by hand.',
        7 => 'Same as row 6.',
    ]);
});

test('duplicates are looked up inside the transaction', function () {
    $outside = DB::transactionLevel();
    $levels = [];
    DB::listen(function (QueryExecuted $query) use (&$levels) {
        if (str_starts_with($query->sql, 'select "first_name"')) {
            $levels[] = DB::transactionLevel();
        }
    });

    importFile(csv("First name,Last name\nAna,Cruz"))->assertJson(['added' => 1]);
    expect($levels)->toBe([$outside + 1]);
});

test('an unexpected failure adds nobody and logs no details', function () {
    $log = Log::spy();
    // The second student gets the QR code of the first, which the database refuses.
    Str::createRandomStringsUsing(fn () => 'same');

    try {
        importFile(csv("First name,Last name\nAna,Cruz\nBen,Reyes"))
            ->assertJsonValidationErrors(['file' => 'no students were added']);
    } finally {
        Str::createRandomStringsNormally();
    }

    expect(Student::count())->toBe(0);
    $log->shouldHaveReceived('error')->once()->withArgs(
        fn (string $message, array $context) => ! str_contains($message.$context['exception'], 'Reyes'),
    );
});

test('at most 1000 students fit in one file', function () {
    $rows = fn (int $count) => csv("First name,Last name\n".implode("\n", array_map(fn (int $i) => "Child {$i},Cruz", range(1, $count))));

    checkFile($rows(1000))->assertJson(['ready' => 1000]);
    checkFile($rows(1001))->assertJsonValidationErrors(['file' => 'more than 1000 students']);
});

test('files that are too big are refused', function () {
    checkFile(UploadedFile::fake()->create('students.xlsx', 5121))->assertJsonValidationErrors(['file' => 'too big']);

    // What PHP reports when the file is over upload_max_filesize.
    $refused = new UploadedFile(__FILE__, 'students.xlsx', null, UPLOAD_ERR_INI_SIZE, true);
    checkFile($refused)->assertJsonValidationErrors(['file' => 'too big']);
});

test('a small file that unpacks to something huge is refused', function (string $entry) {
    $file = rawXlsx('', [$entry => str_repeat(' ', 21 * 1024 * 1024)]);
    expect($file->getSize())->toBeLessThan(100 * 1024);

    checkFile($file)->assertJsonValidationErrors(['file' => 'too much in this file']);
})->with(['xl/worksheets/sheet1.xml', 'xl/sharedStrings.xml']);

test('a file with far too many cells is refused', function () {
    checkFile(rawXlsx('<row r="2">'.str_repeat('<c/>', 60_000).'</row>'))->assertJsonValidationErrors(['file' => 'too much in this file']);
    checkFile(csv("First name,Last name\n".str_repeat(',', 600_000)))->assertJsonValidationErrors(['file' => 'too much in this file']);
});

test('files we cannot read get a friendly message', function (string $name, string $content, string $message) {
    checkFile(uploadOf($content, $name))->assertUnprocessable()->assertJsonValidationErrors(['file' => $message]);
    importFile(uploadOf($content, $name))->assertUnprocessable();
})->with([
    'empty xlsx' => ['a.xlsx', '', 'empty'],
    'empty csv' => ['a.csv', '', 'empty'],
    'blank csv' => ['a.csv', "\n,,\n", 'empty'],
    'only a header' => ['a.csv', 'First name,Last name', 'no students'],
    'old excel' => ['a.xls', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1", '(.xls) do not work'],
    'password' => ['a.xlsx', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1", 'password'],
    'text named xlsx' => ['a.xlsx', "First name,Last name\nAna,Cruz", 'not an Excel'],
    'broken zip' => ['a.xlsx', "PK\x03\x04 nothing here", 'could not read'],
    'image named csv' => ['a.csv', "\x89PNG\r\n\x1A\n\0\0\0\rIHDR", 'could not read'],
    'pdf' => ['a.pdf', '%PDF-1.7', 'not an Excel'],
]);

test('damaged excel files get a friendly message', function () {
    $content = xlsx([HEADER, ['Ana', 'Cruz']])->getContent();
    checkFile(uploadOf(substr($content, 0, intdiv(strlen($content), 2)), 'a.xlsx'))->assertJsonValidationErrors(['file' => 'could not read']);
    checkFile(rawXlsx('<row r="2"><c r="A2" t="s"><v>5</v></c></row>'))->assertJsonValidationErrors(['file' => 'could not read']);
    checkFile(rawXlsx('<row r="2"><c r="A2"><v>'))->assertJsonValidationErrors(['file' => 'could not read']);

    // A phone number in a cell with a date format: ##### in Excel.
    checkFile(xlsx([['First name', 'Last name', 'Phone'], ['Ana', 'Cruz', Cell::fromValue(9171234567, (new Style)->setFormat('m/d/yyyy'))]]))
        ->assertJsonValidationErrors(['file' => 'shows #####']);

    $path = tempnam(sys_get_temp_dir(), 'import-test');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('word/document.xml', '<document/>');
    $zip->close();
    $word = uploadOf(file_get_contents($path), 'a.xlsx');
    unlink($path);
    checkFile($word)->assertJsonValidationErrors(['file' => 'could not read']);
});

test('a file must be sent', function () {
    $this->postJson(route('students.import.check'))->assertJsonValidationErrors(['file' => 'choose a file']);
    $this->postJson(route('students.import.store'), ['file' => 'text'])->assertJsonValidationErrors(['file' => 'choose a file']);
});
