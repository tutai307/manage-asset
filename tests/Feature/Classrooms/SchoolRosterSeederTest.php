<?php

namespace Tests\Feature\Classrooms;

use App\Actions\Classrooms\CreateStudentAccounts;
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
     * @param  list<string>  $names
     */
    private function classList(string $file, string $class, array $names): void
    {
        $strings = ['BẢNG ĐIỂM HỌC KỲ', "Lớp: {$class}", 'STT', 'Họ và tên', ...$names];
        $index = array_flip($strings);
        $cell = fn (string $ref, string $value) => "<c r=\"{$ref}\" t=\"s\"><v>{$index[$value]}</v></c>";

        $rows = '<row r="1">'.$cell('A1', 'BẢNG ĐIỂM HỌC KỲ').'</row>'
            .'<row r="3">'.$cell('A3', "Lớp: {$class}").'</row>'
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
        $zip->addFromString('xl/workbook.xml', "<workbook xmlns=\"{$main}\" xmlns:r=\"{$rel}\"><sheets><sheet name=\"Toán\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', "<sst xmlns=\"{$main}\">".implode('', array_map(fn ($s) => '<si><t>'.htmlspecialchars($s).'</t></si>', $strings)).'</sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', "<worksheet xmlns=\"{$main}\"><sheetData>{$rows}</sheetData></worksheet>");
        $zip->close();
    }

    private function seedRoster(): void
    {
        $seeder = app(SchoolRosterSeeder::class);
        $seeder->path = $this->folder.'/rosters';
        $seeder->run(app(CreateStudentAccounts::class));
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

    public function test_without_class_lists_nothing_happens(): void
    {
        $this->seedRoster();

        $this->assertSame(0, Classroom::query()->count());
    }
}
