<?php

namespace Tests\Feature;

use App\Models\User;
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
            ->assertSee('images/bri-131.svg')
            ->assertSee(route('portal.bcf'));
        $this->get(route('portal.bcf'))->assertRedirect(route('bcf.undian.index'));
    }
}
