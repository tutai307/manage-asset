<?php

namespace Database\Seeders;

use App\Actions\Classrooms\AssignStaff;
use App\Actions\Classrooms\CreateStudentAccounts;
use App\Enums\ClassDuty;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * The school's real classes, students and English teachers, read from the score sheets the school
 * exported: one .xlsx per class (e.g. 6A.xlsx), the first sheet listing the class and the foreign
 * language sheet naming its teacher ("Môn học: NGOẠI NGỮ 1 - GV: …"). Homeroom teachers come from
 * any .docx in the same folder holding a table with a "Giáo viên chủ nhiệm" and a "Lớp" column.
 *
 * Only the trial classes in config('school.pilot_classes') are read: a sheet for any other class
 * is skipped, so no pupil outside the trial is given an account (AM-061).
 *
 * The sheets hold personal data, so they live only in docs/customer-data/ (gitignored) and are
 * never copied into the code. Only full names and classes are kept: the ministry ID, date of
 * birth, gender, marks, comments and other subjects' teachers in the sheets are not read (the
 * English mark is read only by SchoolActivitySeeder, to shape practice history, and never stored).
 *
 * Non-destructive: a class, teacher or student that exists is reused, so the seeder can run again
 * after a new sheet arrives. New accounts get random passwords, written to a CSV beside the
 * sheets for the school to hand out, never to the console log.
 */
class SchoolRosterSeeder extends Seeder
{
    /** Where the sheets are; a test points it elsewhere. */
    public ?string $path = null;

    public function run(CreateStudentAccounts $createStudentAccounts, AssignStaff $assignStaff): void
    {
        $path = $this->path ?? base_path('docs/customer-data/rosters');
        $files = File::isDirectory($path) ? File::glob($path.'/*.xlsx') : [];
        $pilot = (array) config('school.pilot_classes');

        if ($files === []) {
            $this->command?->info("No class lists in {$path}: school roster skipped.");

            return;
        }

        $created = [];
        $imported = 0;

        foreach ($files as $file) {
            ['class' => $name, 'students' => $students, 'englishTeacher' => $teacherName] = $this->readClassList($file);
            $grade = (int) $name[0];

            if (! in_array($name, $pilot, true)) {
                $this->command?->info(basename($file).": {$name} is not a trial class, skipped.");

                continue;
            }

            if ($grade < 6 || $grade > 9 || $students === []) {
                $this->command?->warn(basename($file).': not a grade 6–9 class list, skipped.');

                continue;
            }

            DB::transaction(function () use ($name, $grade, $students, $teacherName, $createStudentAccounts, $assignStaff, &$created) {
                $classroom = Classroom::query()->firstOrCreate(['name' => $name], ['grade' => $grade]);

                if ($teacherName !== null) {
                    $assignStaff->handle($classroom, $this->teacher($teacherName, $created), ClassDuty::EnglishTeacher);
                }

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

            $imported++;
        }

        foreach (File::glob($path.'/*.docx') as $document) {
            foreach ($this->readHomerooms($document) as $class => $teacherName) {
                if (! in_array($class, $pilot, true)) {
                    continue;
                }

                $classroom = Classroom::query()->where('name', $class)->first();

                if ($classroom === null) {
                    $this->command?->warn(basename($document).": class {$class} has no class list, homeroom skipped.");

                    continue;
                }

                DB::transaction(function () use ($assignStaff, $classroom, $teacherName, &$created) {
                    $assignStaff->handle($classroom, $this->teacher($teacherName, $created), ClassDuty::Homeroom);
                });
            }
        }

        if ($created === []) {
            $this->command?->info('Nothing to create: every account already exists. Teachers are assigned to their classes.');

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

        $this->command?->info(count($created)." accounts created from {$imported} class lists.");
        $this->command?->warn("Their passwords are in {$csv}. Keep that file private.");
    }

    /**
     * The teacher account with this name, created on first sight ("Nguyễn Thị Hải Yến" →
     * gv.nguyenthihaiyen). New accounts are added to the credentials list.
     *
     * @param  list<array{0: string, 1: string, 2: string, 3: string}>  $created
     */
    private function teacher(string $name, array &$created): User
    {
        $existing = User::query()->where('role', UserRole::Teacher->value)->where('name', $name)->first();

        if ($existing !== null) {
            return $existing;
        }

        $base = 'gv.'.Str::of(Str::ascii($name))->lower()->replaceMatches('/[^a-z0-9]/', '');
        $username = $base;
        for ($i = 2; User::withTrashed()->where('username', $username)->exists(); $i++) {
            $username = $base.$i;
        }

        $password = CreateStudentAccounts::generatePassword();
        $teacher = User::create(['name' => $name, 'username' => $username, 'password' => $password, 'role' => UserRole::Teacher]);
        $created[] = ['Giáo viên', $name, $username, $password];

        return $teacher;
    }

    /**
     * The class name ("Lớp: 6A", else the file name), the students' full names in list order, from
     * the first sheet, and the English teacher named on the foreign language sheet, if any.
     *
     * @return array{class: string, students: list<string>, englishTeacher: ?string}
     */
    public function readClassList(string $file): array
    {
        $sheets = $this->sheets($file);
        $rows = $sheets[0] ?? [];
        $clean = fn ($value) => trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        $class = pathinfo($file, PATHINFO_FILENAME);
        foreach (array_slice($rows, 0, 6) as $row) {
            if (preg_match('/^Lớp:\s*(\S+)/u', $clean($row[0] ?? ''), $match)) {
                $class = $match[1];
                break;
            }
        }

        // Student rows start with their number (column A); the full name is column C.
        $students = [];
        foreach ($rows as $row) {
            $name = $clean($row[2] ?? '');

            if (preg_match('/^\d+$/', $clean($row[0] ?? '')) && $name !== '') {
                $students[] = mb_substr($name, 0, 100);
            }
        }

        $teacher = null;
        foreach ($sheets as $sheet) {
            foreach (array_slice($sheet, 0, 6) as $row) {
                foreach ($row as $cell) {
                    if (preg_match('/NGOẠI NGỮ 1\s*-\s*GV:\s*(.+)$/u', $clean($cell), $match)) {
                        $teacher ??= mb_substr($match[1], 0, 100);
                    }
                }
            }
        }

        return ['class' => mb_strtoupper($class), 'students' => $students, 'englishTeacher' => $teacher];
    }

    /**
     * Each student's first-term English mark out of 10, in the order of the English sheet: the term
     * average ("ĐTBmhk1"), or the mean of the marks so far when the average is not in yet. Null for
     * a student with no mark. Only the name and this mark are read.
     *
     * @return list<array{name: string, mark: ?float}>
     */
    public function readEnglishMarks(string $file): array
    {
        $clean = fn ($value) => trim((string) preg_replace('/\s+/u', ' ', (string) $value));
        $isEnglish = fn (array $sheet) => collect(array_slice($sheet, 0, 6))->flatten()->contains(fn ($cell) => str_contains($clean($cell), 'NGOẠI NGỮ 1'));
        $sheet = collect($this->sheets($file))->first($isEnglish) ?? [];

        $nameColumn = $averageColumn = $firstMarkColumn = null;
        $marks = [];

        foreach ($sheet as $row) {
            if ($nameColumn === null) {
                foreach ($row as $i => $cell) {
                    $label = str_replace(' ', '', $clean($cell));
                    match (true) {
                        $label === 'Họvàtên' => $nameColumn = $i,
                        $label === 'ĐTBmhk1' => $averageColumn = $i,
                        str_starts_with($label, 'ĐĐGtx') => $firstMarkColumn = $i,
                        default => null,
                    };
                }

                continue;
            }

            $name = mb_substr($clean($row[$nameColumn] ?? ''), 0, 100);

            if (! preg_match('/^\d+$/', $clean($row[0] ?? '')) || $name === '') {
                continue;
            }

            $mark = is_numeric($row[$averageColumn] ?? null) ? (float) $row[$averageColumn] : null;

            if ($mark === null && $firstMarkColumn !== null && $averageColumn !== null) {
                $sofar = array_filter(array_slice($row, $firstMarkColumn, $averageColumn - $firstMarkColumn, true), 'is_numeric');
                $mark = $sofar === [] ? null : array_sum($sofar) / count($sofar);
            }

            $marks[] = ['name' => $name, 'mark' => $mark === null ? null : max(0.0, min(10.0, $mark))];
        }

        return $marks;
    }

    /**
     * Class => homeroom teacher, from the first table of a Word document with a "Giáo viên chủ
     * nhiệm" column and a "Lớp" column. Rows without a class (e.g. a teacher with no class) are
     * skipped.
     *
     * @return array<string, string>
     */
    public function readHomerooms(string $file): array
    {
        $zip = new ZipArchive;

        if ($zip->open($file) !== true || ($content = $zip->getFromName('word/document.xml')) === false) {
            throw new RuntimeException("Cannot open {$file} as a .docx file.");
        }
        $zip->close();

        $document = new SimpleXMLElement($content);
        $find = fn (SimpleXMLElement $node, string $path) => $node->xpath($path) ?: [];
        $text = fn (SimpleXMLElement $node) => trim((string) preg_replace('/\s+/u', ' ', implode('', array_map('strval', $find($node, './/*[local-name()="t"]')))));

        foreach ($find($document, '//*[local-name()="tbl"]') as $table) {
            $teacherColumn = $classColumn = null;
            $homerooms = [];

            foreach ($find($table, './*[local-name()="tr"]') as $row) {
                $cells = array_map($text, $find($row, './*[local-name()="tc"]'));

                if ($teacherColumn === null) {
                    foreach ($cells as $i => $cell) {
                        if (mb_stripos($cell, 'chủ nhiệm') !== false) {
                            $teacherColumn = $i;
                        } elseif (mb_strtolower($cell) === 'lớp') {
                            $classColumn = $i;
                        }
                    }
                    $teacherColumn = $classColumn === null ? null : $teacherColumn;

                    continue;
                }

                $class = mb_strtoupper($cells[$classColumn] ?? '');
                $name = mb_substr($cells[$teacherColumn] ?? '', 0, 100);

                if (preg_match('/^[6-9][A-Z]$/', $class) && $name !== '') {
                    $homerooms[$class] = $name;
                }
            }

            if ($homerooms !== []) {
                return $homerooms;
            }
        }

        return [];
    }

    /**
     * Cell values of every worksheet, in workbook order, as rows of columns indexed from 0.
     *
     * @return list<list<array<int, string>>>
     */
    private function sheets(string $file): array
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

        $targets = [];
        foreach ($find($xml('xl/_rels/workbook.xml.rels'), '//*[local-name()="Relationship"]') as $relation) {
            $target = ltrim((string) $relation['Target'], '/');
            $targets[(string) $relation['Id']] = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
        }

        $sheets = [];
        foreach ($find($xml('xl/workbook.xml'), '//*[local-name()="sheet"]') as $entry) {
            $id = (string) $entry->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $sheet = isset($targets[$id]) ? $xml($targets[$id]) : null;

            if ($sheet === null) {
                continue;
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
            $sheets[] = $rows;
        }

        $zip->close();

        if ($sheets === []) {
            throw new RuntimeException("{$file} has no worksheet.");
        }

        return $sheets;
    }
}
