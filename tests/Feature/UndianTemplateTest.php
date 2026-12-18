<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class UndianTemplateTest extends TestCase
{
    public function test_template_downloads_require_login_and_only_allow_known_types(): void
    {
        $this->get('/bcf-undian/peserta/template')->assertRedirect(route('login'));
        $this->actingAs(new User(['name' => 'Admin']))
            ->get('/bcf-undian/unknown/template')->assertNotFound();
    }

    public function test_downloaded_templates_can_be_filled_and_imported_without_importing_the_guide(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach (['create_peserta_undi_table', 'create_hadiah_undi_table', 'add_harga_to_hadiah_undi_table', 'add_no_urut_to_hadiah_undi_table'] as $migration) {
            (require glob(database_path("migrations/*_{$migration}.php"))[0])->up();
        }

        $this->actingAs(new User(['name' => 'Admin']));
        $samples = [
            'peserta' => ['Nama Uji', '001234', 'KC Uji', 'Teller', 'Belum Menang'],
            'hadiah' => [7, 'Kipas', 'Hadiah Kecil', 5, 3, 150000, 'Kipas meja', 'Aktif'],
        ];

        foreach ($samples as $jenis => $values) {
            $response = $this->get(route('bcf.undian.template', $jenis));
            $response->assertOk()->assertDownload("template-{$jenis}.xlsx");
            $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
            $this->assertSame(['Data', 'Panduan'], $book->getSheetNames());
            $sheet = $book->getSheet(0);
            $rows = array_slice($sheet->toArray(), 1);
            $this->assertEmpty(array_filter($rows, fn ($row) => array_filter($row, 'filled')));
            if ($jenis === 'peserta') {
                $this->assertSame('@', $sheet->getStyle('B2')->getNumberFormat()->getFormatCode());
            }

            $sheet->fromArray($values, null, 'A2');
            $file = UploadedFile::fake()->create("template-{$jenis}.xlsx");
            (new Xlsx($book))->save($file->getPathname());
            $this->post(route("bcf.undian.{$jenis}.import"), ['file' => $file])
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertDatabaseCount("{$jenis}_undi", 1);
        }

        $this->assertDatabaseHas('peserta_undi', [
            'nama' => 'Nama Uji', 'pn' => '001234', 'unit_kerja' => 'KC Uji', 'jabatan' => 'Teller', 'status' => 'Belum Menang',
        ]);
        $this->assertDatabaseHas('hadiah_undi', [
            'no_urut' => 7, 'nama_hadiah' => 'Kipas', 'kategori' => 'Hadiah Kecil', 'stock_total' => 5,
            'stock_sisa' => 3, 'harga' => 150000, 'deskripsi' => 'Kipas meja', 'status' => true,
        ]);
    }
}
