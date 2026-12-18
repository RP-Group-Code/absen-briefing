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
            ->assertOk()->assertSeeInOrder(['id="pemenang"', 'id="hadiah"', 'id="peserta"'], false)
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

    public function test_manual_presets_have_their_own_authenticated_page(): void
    {
        $url = route('bcf.undian.manual');
        $this->get('/undi-manual')->assertRedirect(route('login'));
        $this->actingAs(new User(['name' => 'Admin']));
        $gift = HadiahUndi::create(['nama_hadiah' => 'Sepeda', 'kategori' => 'Grand Prize']);
        $this->get($url)->assertOk()->assertSee('Simpan Preset Pemenang')
            ->assertSee('Sepeda')->assertSee(route('bcf.undian.index').'#pemenang')
            ->assertSee(route('bcf.undian.live'));
        $data = ['peserta_undi_id' => 1, 'hadiah_undi_id' => $gift->id];
        $this->post(route('bcf.undian.manual.store'), $data)->assertRedirect($url);
        $preset = ManualUndian::sole();
        $this->get(route('bcf.undian.index').'?peserta_per_page=25')->assertOk()->assertSee($url)
            ->assertSee('Lihat preset')->assertDontSee('Simpan Preset Pemenang');
        $this->get($url)->assertOk()->assertSee('Batalkan Preset')
            ->assertViewHas('pesertaEligible', fn ($rows) => ! $rows->contains('id', 1));
        $this->post(route('bcf.undian.manual.store'), $data)->assertRedirect($url);
        $this->assertDatabaseCount('manual_undian', 1);
        $this->delete(route('bcf.undian.manual.destroy', $preset->id))->assertRedirect($url);
        $this->assertDatabaseCount('manual_undian', 0);
    }

    private function recordWinners(int $count): HadiahUndi
    {
        $gift = HadiahUndi::create([
            'nama_hadiah' => 'Kipas', 'kategori' => 'Doorprize',
            'stock_total' => $count, 'stock_sisa' => 0, 'status' => false,
        ]);
        foreach (range(1, $count) as $id) {
            PesertaUndi::findOrFail($id)->update(['status' => 'Menang']);
            Pemenang::create(['peserta_undi_id' => $id, 'hadiah_undi_id' => $gift->id, 'undian_ke' => $id, 'won_at' => now()]);
        }

        return $gift;
    }

    public function test_winner_table_filters_and_paginates_before_the_other_sections(): void
    {
        $this->recordWinners(12);
        $this->actingAs(new User(['name' => 'Admin']));
        $url = route('bcf.undian.index');
        $this->get($url.'?pemenang_search=Doorprize')
            ->assertOk()->assertSeeInOrder(['Daftar Pemenang', 'Batalkan kemenangan', 'Daftar Peserta'])
            ->assertViewHas('pemenang', fn ($page) => $page->count() === 10 && $page->total() === 12);
        $this->get($url.'?pemenang_search=Kipas&pemenang_page=2')
            ->assertViewHas('pemenang', fn ($page) => $page->count() === 2);
        foreach (['Peserta 12', '00012', 'Cabang', '#12'] as $term) {
            $this->get(route('bcf.undian.index', ['pemenang_search' => $term]))
                ->assertViewHas('pemenang', fn ($page) => $page->total() === 1 && $page->first()->peserta_undi_id === 12);
        }
        $this->get($url.'?pemenang_per_page=25')->assertViewHas('pemenang', fn ($page) => $page->count() === 12);
        $this->get($url.'?pemenang_page=3')->assertRedirect($url.'?pemenang_page=2#pemenang');
    }

    public function test_only_confirmed_winner_is_removed_with_current_account_password(): void
    {
        $gift = $this->recordWinners(2);
        $url = route('bcf.undian.reject');
        $payload = ['ids' => [1], 'password' => 'valid-password', 'confirmed' => true];
        $this->postJson($url, $payload)->assertUnauthorized();
        $this->actingAs(new User(['name' => 'Admin', 'password' => 'valid-password']));
        $this->postJson($url, ['ids' => [1]])->assertJsonValidationErrors(['password', 'confirmed']);
        $this->postJson($url, ['password' => 'wrong'] + $payload)->assertJsonValidationErrors('password');
        $this->postJson($url, ['confirmed' => false] + $payload)->assertJsonValidationErrors('confirmed');
        $this->postJson($url, ['ids' => [1, 99]] + $payload)->assertJsonValidationErrors('ids');
        $this->assertDatabaseCount('pemenang', 2);
        $this->assertSame(0, $gift->refresh()->stock_sisa);
        $this->assertDatabaseHas('peserta_undi', ['id' => 1, 'status' => 'Menang']);

        $this->postJson($url, $payload)->assertOk()->assertJson(['success' => true]);
        $this->postJson($url, $payload)->assertJsonValidationErrors('ids');
        $this->assertDatabaseCount('pemenang', 1);
        $this->assertDatabaseHas('pemenang', ['peserta_undi_id' => 2]);
        $this->assertDatabaseHas('peserta_undi', ['id' => 1, 'status' => 'Belum Menang']);
        $this->assertDatabaseHas('peserta_undi', ['id' => 2, 'status' => 'Menang']);
        $this->assertTrue($gift->refresh()->status);
        $this->assertSame(1, $gift->stock_sisa);
    }

    public function test_live_batch_cancellation_returns_each_unit_of_the_same_prize(): void
    {
        $gift = $this->recordWinners(3);
        $this->actingAs(new User(['name' => 'Admin', 'password' => 'valid-password']));
        $this->postJson(route('bcf.undian.reject'), [
            'ids' => [1, 2, 3], 'password' => 'valid-password', 'confirmed' => true,
        ])->assertOk();
        $this->assertSame(3, $gift->refresh()->stock_sisa);
        $this->assertDatabaseCount('pemenang', 0);
    }
}
