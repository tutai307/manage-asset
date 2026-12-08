<?php

namespace Tests\Feature\Classrooms;

use App\Enums\ClassDuty;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use Database\Seeders\SchoolRosterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * The school's class lists become classes and student accounts; nothing but names is kept.
 */
class SchoolRosterSeederTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/roster-'.uniqid());
        File::ensureDirectoryExists($this->folder.'/rosters');

        // The classes this test works with are the trial's; one test narrows the trial again.
        config(['school.pilot_classes' => ['6A', '6B', '6C', '7A', '7B', '8C', '9G']]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    /**
     * A class list laid out like the school's export: title rows, a header, then one row per
     * student with number, ministry ID, full name, birth date and gender. Invented names only.
     *
     * With a teacher, a second sheet names the class's English teacher as the export does.
     *
     * @param  list<string>  $names
     */
    private function classList(string $file, string $class, array $names, ?string $teacher = null): void
    {
        $subject = "Môn học: NGOẠI NGỮ 1 - GV: {$teacher}";
        $strings = ['BẢNG ĐIỂM HỌC KỲ', "Lớp: {$class}", 'STT', 'Họ và tên', 'Môn học: TOÁN - GV: Giáo Viên Toán', $subject, ...$names];
        $index = array_flip($strings);
        $cell = fn (string $ref, string $value) => "<c r=\"{$ref}\" t=\"s\"><v>{$index[$value]}</v></c>";

        $rows = '<row r="1">'.$cell('A1', 'BẢNG ĐIỂM HỌC KỲ').'</row>'
            .'<row r="3">'.$cell('A3', "Lớp: {$class}").$cell('G3', 'Môn học: TOÁN - GV: Giáo Viên Toán').'</row>'
            .'<row r="5">'.$cell('A5', 'STT').$cell('C5', 'Họ và tên').'</row>';
        foreach ($names as $i => $name) {
            $r = $i + 7;
            $rows .= "<row r=\"{$r}\"><c r=\"A{$r}\"><v>".($i + 1)."</v></c><c r=\"B{$r}\"><v>99887766{$i}</v></c>"
                .$cell("C{$r}", $name)."<c r=\"D{$r}\" t=\"inlineStr\"><is><t>01/02/2015</t></is></c></row>";
        }

        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $zip = new ZipArchive;
        $zip->open($file, ZipArchive::CREATE);
        $zip->addFromString('xl/workbook.xml', "<workbook xmlns=\"{$main}\" xmlns:r=\"{$rel}\"><sheets><sheet name=\"Toán\" sheetId=\"1\" r:id=\"rId1\"/><sheet name=\"Ngoạingữ1\" sheetId=\"2\" r:id=\"rId2\"/></sheets></workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="worksheet" Target="/xl/worksheets/sheet2.xml"/></Relationships>');
        $language = $teacher === null ? '' : '<row r="3">'.$cell('G3', $subject).'</row>';
        $zip->addFromString('xl/worksheets/sheet2.xml', "<worksheet xmlns=\"{$main}\"><sheetData>{$language}</sheetData></worksheet>");
        $zip->addFromString('xl/sharedStrings.xml', "<sst xmlns=\"{$main}\">".implode('', array_map(fn ($s) => '<si><t>'.htmlspecialchars($s).'</t></si>', $strings)).'</sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', "<worksheet xmlns=\"{$main}\"><sheetData>{$rows}</sheetData></worksheet>");
        $zip->close();
    }

    private function seedRoster(): void
    {
        $seeder = app(SchoolRosterSeeder::class);
        $seeder->path = $this->folder.'/rosters';
        app()->call([$seeder, 'run']);
    }

    public function test_every_class_list_becomes_a_class_with_its_students(): void
    {
        $this->classList($this->folder.'/rosters/6A.xlsx', '6A', ['Học Sinh Một', 'Học Sinh Hai']);
        $this->classList($this->folder.'/rosters/9G.xlsx', '9G', ['Học Sinh Ba']);

        $this->seedRoster();

        $this->assertSame(6, Classroom::query()->where('name', '6A')->value('grade'));
        $this->assertSame(['Học Sinh Hai', 'Học Sinh Một'], Classroom::query()->where('name', '6A')->first()->students()->orderBy('name')->pluck('name')->all());
        $this->assertSame(['Học Sinh Ba'], Classroom::query()->where('name', '9G')->first()->students()->pluck('name')->all());
        $this->assertSame(3, User::query()->where('role', UserRole::Student->value)->count());
    }

    public function test_only_names_are_kept_and_passwords_go_to_a_private_file(): void
    {
        $this->classList($this->folder.'/rosters/7B.xlsx', '7B', ['Học Sinh Bốn']);

        $this->seedRoster();

        $stored = json_encode(DB::table('users')->get());
        $this->assertStringNotContainsString('998877660', $stored);
        $this->assertStringNotContainsString('01/02/2015', $stored);

        $csv = File::glob($this->folder.'/roster-accounts-*.csv');
        $this->assertCount(1, $csv);
        $this->assertStringContainsString('hs.hocsinhbon', File::get($csv[0]));
    }

    public function test_running_again_creates_nobody_twice(): void
    {
        $this->classList($this->folder.'/rosters/8C.xlsx', '8C', ['Học Sinh Năm', 'Học Sinh Năm']);

        $this->seedRoster();
        $this->seedRoster();

        // Two students with the same full name are both kept, and only once each.
        $this->assertSame(2, Classroom::query()->where('name', '8C')->first()->students()->count());
    }

    public function test_each_class_gets_the_english_teacher_named_in_its_list(): void
    {
        $this->classList($this->folder.'/rosters/6A.xlsx', '6A', ['Học Sinh Một'], 'Cô Giáo Một');
        $this->classList($this->folder.'/rosters/6B.xlsx', '6B', ['Học Sinh Hai'], 'Cô Giáo Một');
        $this->classList($this->folder.'/rosters/7A.xlsx', '7A', ['Học Sinh Ba'], 'Cô Giáo Hai');

        $this->seedRoster();
        $this->seedRoster();

        $teachers = User::query()->where('role', UserRole::Teacher->value)->orderBy('name')->get();
        $this->assertSame(['Cô Giáo Hai', 'Cô Giáo Một'], $teachers->pluck('name')->all());
        $this->assertSame('gv.cogiaomot', $teachers[1]->username);
        $this->assertSame(['6A', '6B'], $teachers[1]->staffedClassrooms()->orderBy('name')->pluck('name')->all());
        $this->assertTrue(Classroom::query()->where('name', '7A')->first()->hasDuty($teachers[0], ClassDuty::EnglishTeacher));
        // The maths teacher on the first sheet is not an English teacher.
        $this->assertFalse(User::query()->where('name', 'Giáo Viên Toán')->exists());

        $csv = File::get(File::glob($this->folder.'/roster-accounts-*.csv')[0]);
        $this->assertStringContainsString('gv.cogiaomot', $csv);
    }

    public function test_homeroom_teachers_come_from_the_word_list(): void
    {
        $this->classList($this->folder.'/rosters/6A.xlsx', '6A', ['Học Sinh Một'], 'Cô Giáo Một');
        $this->classList($this->folder.'/rosters/7A.xlsx', '7A', ['Học Sinh Hai'], 'Cô Giáo Một');

        // A handover list as the school writes it: title, a table, a teacher without a class.
        $cell = fn (string $text) => '<w:tc><w:p><w:r><w:t>'.htmlspecialchars($text).'</w:t></w:r></w:p></w:tc>';
        $row = fn (string ...$cells) => '<w:tr>'.implode('', array_map($cell, $cells)).'</w:tr>';
        $zip = new ZipArchive;
        $zip->open($this->folder.'/rosters/gvcn.docx', ZipArchive::CREATE);
        $zip->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .'<w:p><w:r><w:t>DANH SÁCH</w:t></w:r></w:p><w:tbl>'
            .$row('STT', 'Giáo viên chủ nhiệm', 'Lớp', 'Ký nhận')
            .$row('1', 'Cô Chủ Nhiệm', '6A', '')
            .$row('2', 'Cô Giáo Một', '7a', 'GV tiếng Anh')
            .$row('3', 'Cô Không Lớp', '', '')
            .'</w:tbl></w:body></w:document>');
        $zip->close();

        $this->seedRoster();
        $this->seedRoster();

        $homeroom = fn (string $class) => Classroom::query()->where('name', $class)->first()->homeroomTeachers()->pluck('name')->all();
        $this->assertSame(['Cô Chủ Nhiệm'], $homeroom('6A'));
        // The same person keeps one account for both duties.
        $this->assertSame(['Cô Giáo Một'], $homeroom('7A'));
        $this->assertSame(1, User::query()->where('name', 'Cô Giáo Một')->count());
        $this->assertFalse(User::query()->where('name', 'Cô Không Lớp')->exists());
        $this->assertStringContainsString('gv.cochunhiem', File::get(File::glob($this->folder.'/roster-accounts-*.csv')[0]));
    }

    public function test_a_class_outside_the_trial_is_not_read(): void
    {
        config(['school.pilot_classes' => ['9G']]);
        $this->classList($this->folder.'/rosters/6A.xlsx', '6A', ['Học Sinh Một'], 'Cô Giáo Một');
        $this->classList($this->folder.'/rosters/9G.xlsx', '9G', ['Học Sinh Hai']);

        $this->seedRoster();

        $this->assertSame(['9G'], Classroom::query()->pluck('name')->all());
        $this->assertSame(['Học Sinh Hai'], User::query()->where('role', UserRole::Student->value)->pluck('name')->all());
        $this->assertFalse(User::query()->where('name', 'Cô Giáo Một')->exists());
    }

    public function test_without_class_lists_nothing_happens(): void
    {
        $this->seedRoster();

        $this->assertSame(0, Classroom::query()->count());
    }
}
