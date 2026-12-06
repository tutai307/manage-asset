<?php

namespace Database\Seeders;

use App\Actions\Classrooms\CreateStudentAccounts;
use App\Models\Classroom;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * The school's real classes and students, read from the score sheets the school exported
 * (one .xlsx per class, e.g. 6A.xlsx, the first sheet listing the class).
 *
 * The sheets hold minors' personal data, so they live only in docs/customer-data/ (gitignored)
 * and are never copied into the code. Only each student's full name and class are kept: the
 * ministry ID, date of birth, gender, marks, comments and teacher names in the sheets are not read.
 *
 * Non-destructive: a class that exists is reused and a student already in it is skipped, so the
 * seeder can run again after a new sheet arrives. New accounts get random passwords, written to a
 * CSV beside the sheets for the teachers to hand out, never to the console log.
 */
class SchoolRosterSeeder extends Seeder
{
    /** Where the sheets are; a test points it elsewhere. */
    public ?string $path = null;

    public function run(CreateStudentAccounts $createStudentAccounts): void
    {
        $path = $this->path ?? base_path('docs/customer-data/rosters');
        $files = File::isDirectory($path) ? File::glob($path.'/*.xlsx') : [];

        if ($files === []) {
            $this->command?->info("No class lists in {$path}: school roster skipped.");

            return;
        }

        $created = [];

        foreach ($files as $file) {
            ['class' => $name, 'students' => $students] = $this->readClassList($file);
            $grade = (int) $name[0];

            if ($grade < 6 || $grade > 9 || $students === []) {
                $this->command?->warn(basename($file).': not a grade 6–9 class list, skipped.');

                continue;
            }

            DB::transaction(function () use ($name, $grade, $students, $createStudentAccounts, &$created) {
                $classroom = Classroom::query()->firstOrCreate(['name' => $name], ['grade' => $grade]);

                // Two students may share a full name, so names are compared as counts.
                $missing = $students;
                foreach ($classroom->students()->withTrashed()->pluck('name') as $enrolled) {
                    $at = array_search($enrolled, $missing, true);
                    if ($at !== false) {
                        unset($missing[$at]);
                    }
                }

                foreach ($createStudentAccounts->handle($classroom, array_values($missing)) as $account) {
                    $created[] = [$name, $account['name'], $account['username'], $account['password']];
                }
            });
        }

        if ($created === []) {
            $this->command?->info('Nothing to create: every student already has an account.');

            return;
        }

        $csv = dirname($path).'/roster-accounts-'.now()->format('Ymd-His').'.csv';
        $handle = fopen($csv, 'w');
        fwrite($handle, "\u{FEFF}"); // so Excel opens the Vietnamese names correctly
        fputcsv($handle, ['Lớp', 'Họ và tên', 'Tên đăng nhập', 'Mật khẩu']);
        foreach ($created as $row) {
            fputcsv($handle, $row);
        }
        fclose($handle);

        $this->command?->info(count($created).' student accounts created in '.count($files).' classes.');
        $this->command?->warn("Their passwords are in {$csv}. Keep that file private.");
    }

    /**
     * The class name ("Lớp: 6A", else the file name) and the students' full names, in list order,
     * from the first sheet.
     *
     * @return array{class: string, students: list<string>}
     */
    public function readClassList(string $file): array
    {
        $rows = $this->firstSheet($file);

        $class = pathinfo($file, PATHINFO_FILENAME);
        foreach (array_slice($rows, 0, 6) as $row) {
            if (preg_match('/^Lớp:\s*(\S+)/u', trim((string) ($row[0] ?? '')), $match)) {
                $class = $match[1];
                break;
            }
        }

        // Student rows start with their number (column A); the full name is column C.
        $students = [];
        foreach ($rows as $row) {
            $name = trim((string) preg_replace('/\s+/u', ' ', (string) ($row[2] ?? '')));

            if (preg_match('/^\d+$/', trim((string) ($row[0] ?? ''))) && $name !== '') {
                $students[] = mb_substr($name, 0, 100);
            }
        }

        return ['class' => mb_strtoupper($class), 'students' => $students];
    }

    /**
     * Cell values of the first worksheet, as rows of columns indexed from 0.
     *
     * @return list<array<int, string>>
     */
    private function firstSheet(string $file): array
    {
        $zip = new ZipArchive;

        if ($zip->open($file) !== true) {
            throw new RuntimeException("Cannot open {$file} as an .xlsx file.");
        }

        $xml = fn (string $name) => ($content = $zip->getFromName($name)) === false ? null : new SimpleXMLElement($content);

        // Spreadsheet programs differ in namespace prefixes, so elements are found by local name.
        $find = fn (SimpleXMLElement $node, string $path) => $node->xpath($path) ?: [];
        $text = fn (SimpleXMLElement $node) => trim(implode('', array_map('strval', $find($node, './/*[local-name()="t"]'))));

        $shared = [];
        if ($strings = $xml('xl/sharedStrings.xml')) {
            foreach ($find($strings, '//*[local-name()="si"]') as $item) {
                $shared[] = $text($item);
            }
        }

        $first = $find($xml('xl/workbook.xml'), '//*[local-name()="sheet"]')[0] ?? null;
        $firstId = $first === null ? '' : (string) $first->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        $target = '';
        foreach ($find($xml('xl/_rels/workbook.xml.rels'), '//*[local-name()="Relationship"]') as $relation) {
            if ((string) $relation['Id'] === $firstId) {
                $target = ltrim((string) $relation['Target'], '/');
            }
        }
        $sheet = $target === '' ? null : $xml(str_starts_with($target, 'xl/') ? $target : 'xl/'.$target);
        $zip->close();

        if ($sheet === null) {
            throw new RuntimeException("{$file} has no worksheet.");
        }

        $rows = [];
        foreach ($find($sheet, '//*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
            $cells = [];
            foreach ($find($row, './*[local-name()="c"]') as $cell) {
                preg_match('/^[A-Z]+/', (string) $cell['r'], $letters);
                $column = 0;
                foreach (str_split($letters[0] ?? 'A') as $letter) {
                    $column = $column * 26 + ord($letter) - 64;
                }

                $value = $find($cell, './*[local-name()="v"]')[0] ?? null;
                $cells[$column - 1] = match ((string) $cell['t']) {
                    's' => $shared[(int) $value] ?? '',
                    'inlineStr' => $text($cell),
                    default => (string) $value,
                };
            }
            $rows[] = $cells;
        }

        return $rows;
    }
}
