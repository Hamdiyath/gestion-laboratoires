<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_credentials_sign_in_and_open_the_inventory(): void
    {
        $user = User::factory()->create(['email' => 'awa@labo.test']);

        $this->post(route('login.store'), ['email' => 'awa@labo.test', 'password' => 'password'])
            ->assertRedirect(route('equipment.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_deactivated_account_cannot_sign_in(): void
    {
        User::factory()->inactive()->create(['email' => 'ancien@labo.test']);

        $this->post(route('login.store'), ['email' => 'ancien@labo.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Identifiants incorrects ou compte désactivé.']);

        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'awa@labo.test']);

        $this->post(route('login.store'), ['email' => 'awa@labo.test', 'password' => 'faux'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_signing_out_returns_to_the_login_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
