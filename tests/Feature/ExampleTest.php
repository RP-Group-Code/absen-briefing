<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_authenticated_portal_shows_bri_anniversary_entry(): void
    {
        $this->actingAs(new User(['name' => 'Admin']));
        $this->get('/')->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk()
            ->assertSee('HUT ke-131 BRI')
            ->assertSee('data:image/svg+xml;base64,')
            ->assertSee(route('portal.bcf'));
        $this->get(route('portal.bcf'))->assertRedirect(route('bcf.undian.index'));
    }

    public function test_undian_embeds_both_stylesheets_and_logo_without_public_asset_urls(): void
    {
        $emptyPage = new LengthAwarePaginator([], 0, 10);
        $html = view('bcf.undian', [
            'errors' => new ViewErrorBag(),
            'dashboard' => array_fill_keys([
                'total_peserta', 'peserta_aktif', 'total_hadiah', 'sisa_hadiah', 'total_pemenang',
            ], 0),
            'hadiah' => $emptyPage,
            'peserta' => $emptyPage,
            'pemenang' => $emptyPage,
            'recentWinner' => null,
            'pesertaEligible' => [],
            'hadiahEligible' => [],
            'manualUndianList' => [],
        ])->render();

        foreach (['hut', 'undian'] as $name) {
            $this->assertStringContainsString(file_get_contents(resource_path("css/{$name}.css")), $html);
            $this->assertStringNotContainsString("/css/{$name}.css", $html);
        }

        $logo = base64_encode(file_get_contents(resource_path('images/bri-131.svg')));
        $this->assertStringContainsString('src="data:image/svg+xml;base64,'.$logo.'"', $html);
    }
}
