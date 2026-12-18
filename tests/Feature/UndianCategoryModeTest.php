<?php

namespace Tests\Feature;

use App\Models\HadiahUndi;
use App\Models\PesertaUndi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UndianCategoryModeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach (['bcf_registrasis', 'bcf_team_quotas', 'peserta_undi', 'hadiah_undi', 'pemenang', 'manual_undian', 'undian_category_modes'] as $table) {
            (require glob(database_path("migrations/*_create_{$table}_table.php"))[0])->up();
        }

        foreach (['Suvenir', ' SUVENIR ', 'Hadiah Besar', 'Hadiah Kecil'] as $index => $category) {
            HadiahUndi::create([
                'nama_hadiah' => 'Hadiah '.($index + 1), 'kategori' => $category,
                'stock_total' => 2, 'stock_sisa' => $index === 1 ? 1 : 2, 'status' => true,
            ]);
        }
        foreach (range(1, 3) as $id) {
            PesertaUndi::create(['nama' => "Peserta $id", 'status' => 'Belum Menang']);
        }
    }

    private function saveMode(string $mode, string $category = 'suvenir'): void
    {
        $this->actingAs(new User(['name' => 'Admin']));
        $this->put(route('bcf.undian.categories.update'), [
            'categories' => [['kategori' => $category, 'mode' => $mode]],
        ])->assertSessionHasNoErrors()->assertSessionHas('modes_saved')->assertRedirect(route('bcf.registrasi.admin'));
    }

    public function test_settings_menu_is_visible_before_selecting_a_prize_and_saves_the_mode(): void
    {
        $url = route('bcf.undian.settings');
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(new User(['name' => 'Admin']));

        foreach (['bcf.undian.index', 'bcf.registrasi.admin', 'bcf.undian.live'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('href="'.$url.'"', false)
                ->assertSeeText('Pengaturan Undian');
        }

        $this->get($url)->assertOk()->assertSeeText('Suvenir')->assertSeeText('Simpan pengaturan undian');
        $this->put(route('bcf.undian.categories.update'), [
            'source' => 'settings',
            'categories' => [['kategori' => 'suvenir', 'mode' => 'category']],
        ])->assertRedirect($url)->assertSessionHas('modes_saved');
        $this->get(route('bcf.undian.live'))->assertOk()->assertSeeText('Suvenir (semua hadiah)');
    }

    public function test_doorprize_can_draw_all_stock_by_category_without_selecting_an_item(): void
    {
        $this->actingAs(new User(['name' => 'Admin']));
        HadiahUndi::whereIn('id', [1, 2])->update(['kategori' => 'Doorprize']);
        $this->get(route('bcf.undian.live'))->assertOk()
            ->assertSee('value="Doorprize" data-mode="category" data-stock="3"', false);

        $this->post(route('bcf.undian.draw'), [
            'hadiah_kategori' => 'Doorprize', 'draw_mode' => 'category',
        ])->assertSessionHasNoErrors()->assertSessionHas('undian_winner.mode', 'batch');

        $this->assertSame(3, DB::table('pemenang')->distinct()->count('peserta_undi_id'));
        $this->assertSame([0, 0, 2, 2], HadiahUndi::orderBy('id')->pluck('stock_sisa')->all());
    }

    public function test_old_doorprize_default_is_corrected_once_and_admin_can_still_override_it(): void
    {
        HadiahUndi::whereKey(1)->update(['kategori' => 'Doorprize']);
        $this->saveMode('single', 'doorprize');
        $this->saveMode('single', 'suvenir');
        (require database_path('migrations/2026_12_19_000002_enable_doorprize_category_draw.php'))->up();
        $this->assertDatabaseHas('undian_category_modes', ['kategori' => 'doorprize', 'mode' => 'category']);
        $this->assertDatabaseHas('undian_category_modes', ['kategori' => 'suvenir', 'mode' => 'single']);

        $this->saveMode('single', 'doorprize');
        $this->get(route('bcf.undian.live'))->assertOk()
            ->assertSee('value="Doorprize" data-mode="single"', false);
    }

    public function test_only_authenticated_users_can_save_valid_settings(): void
    {
        $url = route('bcf.undian.categories.update');
        $this->put($url)->assertRedirect(route('login'));
        $this->actingAs(new User(['name' => 'Admin']))->put($url, [
            'categories' => [['kategori' => 'unknown', 'mode' => 'wrong']],
        ])->assertSessionHasErrors(['categories.0.kategori', 'categories.0.mode']);
        $this->assertDatabaseCount('undian_category_modes', 0);
    }

    public function test_category_draw_assigns_remaining_active_stock_once_to_distinct_participants(): void
    {
        $this->saveMode('category');
        HadiahUndi::create(['nama_hadiah' => 'Nonaktif', 'kategori' => 'Suvenir', 'status' => false]);
        $this->get(route('bcf.registrasi.admin'))->assertOk()->assertSee('3 hadiah tersedia');
        $this->get(route('bcf.undian.live'))->assertOk()
            ->assertSee('data-mode="category" data-stock="3"', false)
            ->assertSee('Hadiah Kecil (semua hadiah)')
            ->assertSee('data-mode="item"', false);

        $assignments = [];
        foreach ([1, 1, 2] as $i => $id) {
            $assignments[] = ['peserta_undi_id' => $i + 1, 'hadiah_undi_id' => $id];
        }
        $this->post(route('bcf.undian.draw'), [
            'hadiah_kategori' => 'Suvenir', 'draw_mode' => 'category',
            'batch_assignments' => json_encode($assignments), 'redirect_to' => 'live',
        ])->assertSessionHasNoErrors()->assertSessionHas('undian_winner.mode', 'batch');

        $this->assertSame(3, DB::table('pemenang')->distinct()->count('peserta_undi_id'));
        $this->assertSame(3, PesertaUndi::where('status', 'Menang')->count());
        $this->assertSame([0, 0, 2, 2, 1], HadiahUndi::orderBy('id')->pluck('stock_sisa')->all());
    }

    public function test_insufficient_participants_and_stale_settings_leave_stock_intact(): void
    {
        $this->saveMode('category');
        PesertaUndi::first()->update(['status' => 'Menang']);
        $payload = ['hadiah_kategori' => 'Suvenir', 'draw_mode' => 'category'];
        $this->post(route('bcf.undian.draw'), $payload)->assertSessionHasErrors('undian');
        $this->saveMode('single');
        $this->post(route('bcf.undian.draw'), $payload + ['hadiah_undi_id' => 1])->assertSessionHasErrors('undian');
        $this->assertDatabaseCount('pemenang', 0);
        $this->assertSame(7, HadiahUndi::sum('stock_sisa'));
    }

    public function test_item_and_single_draws_only_use_selected_prize(): void
    {
        $this->saveMode('item');
        $this->post(route('bcf.undian.draw'), [
            'hadiah_kategori' => 'Suvenir', 'hadiah_undi_id' => 1, 'draw_mode' => 'item',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pemenang', 2);
        $this->saveMode('single', 'hadiah kecil');
        $this->post(route('bcf.undian.draw'), [
            'hadiah_kategori' => 'Hadiah Kecil', 'hadiah_undi_id' => 4, 'draw_mode' => 'single',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pemenang', 3);
        $this->assertSame([0, 1, 2, 1], HadiahUndi::orderBy('id')->pluck('stock_sisa')->all());
    }
}
