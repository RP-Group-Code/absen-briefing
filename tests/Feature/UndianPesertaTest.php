<?php

namespace Tests\Feature;

use App\Models\HadiahUndi;
use App\Models\ManualUndian;
use App\Models\Pemenang;
use App\Models\PesertaUndi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UndianPesertaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach (['peserta_undi', 'hadiah_undi', 'pemenang', 'manual_undian'] as $table) {
            (require glob(database_path("migrations/*_create_{$table}_table.php"))[0])->up();
        }
        foreach (range(1, 12) as $id) {
            PesertaUndi::create([
                'nama' => "Peserta $id", 'pn' => "000$id", 'status' => 'Belum Menang',
                'unit_kerja' => $id === 12 ? 'Cabang' : 'Pusat', 'jabatan' => $id === 1 ? 'Teller' : 'Staf',
            ]);
        }
    }

    public function test_search_and_pagination_cover_all_participants(): void
    {
        $this->actingAs(new User(['name' => 'Admin']));
        $url = route('bcf.undian.index');
        $this->get($url.'?peserta_search=Pusat')
            ->assertOk()->assertSeeInOrder(['id="peserta"', 'id="hadiah"'], false)
            ->assertSee('peserta_search=Pusat&amp;peserta_page=2#peserta', false)
            ->assertViewHas('peserta', fn ($page) => $page->count() === 10 && $page->total() === 11);
        $this->get($url.'?peserta_search=Pusat&peserta_page=2')
            ->assertOk()->assertViewHas('peserta', fn ($page) => $page->count() === 1 && $page->first()->id === 1);
        foreach (['00012', 'Cabang', 'Teller', 'Peserta 12'] as $keyword) {
            $this->get(route('bcf.undian.index', ['peserta_search' => $keyword]))
                ->assertOk()->assertViewHas('peserta', fn ($page) => $page->total() === 1);
        }
        $this->get($url.'?peserta_per_page=25')->assertViewHas('peserta', fn ($page) => $page->count() === 12);
        $this->get($url.'?peserta_search=xyz')->assertSeeText('Tidak ada peserta yang cocok');
    }

    public function test_deletion_requires_login_and_confirmation_and_keeps_search_context(): void
    {
        $filters = ['peserta_search' => 'Pusat', 'peserta_page' => 2];
        $url = route('bcf.undian.peserta.destroy', ['peserta' => 1] + $filters);
        $this->delete($url, ['confirmed' => 1])->assertRedirect(route('login'));
        $this->actingAs(new User(['name' => 'Admin']));
        $this->delete($url)->assertSessionHasErrors('confirmed');
        $this->assertDatabaseCount('peserta_undi', 12);
        $this->delete($url, ['confirmed' => 1])->assertRedirect(route('bcf.undian.index', $filters).'#peserta');
        $this->assertDatabaseMissing('peserta_undi', ['id' => 1]);
        $this->assertDatabaseCount('peserta_undi', 11);
        $this->get(route('bcf.undian.index', $filters))->assertRedirect(route('bcf.undian.index').'?peserta_search=Pusat&peserta_page=1#peserta');
    }

    public function test_winners_and_manual_assignments_are_protected_from_cascading_deletes(): void
    {
        $this->actingAs(new User(['name' => 'Admin']));
        $gift = HadiahUndi::create(['nama_hadiah' => 'TV']);
        Pemenang::create(['peserta_undi_id' => 1, 'hadiah_undi_id' => $gift->id, 'undian_ke' => 1, 'won_at' => now()]);
        ManualUndian::create(['peserta_undi_id' => 2, 'hadiah_undi_id' => $gift->id]);
        foreach ([1, 2] as $id) {
            $this->delete(route('bcf.undian.peserta.destroy', $id), ['confirmed' => 1])->assertSessionHasErrors('peserta');
        }
        $this->assertDatabaseCount('peserta_undi', 12);
        $this->assertDatabaseCount('pemenang', 1);
        $this->assertDatabaseCount('manual_undian', 1);
    }
}
