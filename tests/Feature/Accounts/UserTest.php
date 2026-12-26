<?php

namespace Tests\Feature\Accounts;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_factory_cree_un_compte_actif_par_defaut(): void
    {
        $user = User::factory()->create()->fresh();

        $this->assertTrue($user->is_active);
        $this->assertFalse($user->must_change_password);
        $this->assertSame(0, $user->failed_login_attempts);
        $this->assertNull($user->locked_until);
    }

    public function test_le_mot_de_passe_est_hache(): void
    {
        $user = User::factory()->create(['password' => 'secret-1234'])->fresh();

        $this->assertNotSame('secret-1234', $user->password);
        $this->assertTrue(Hash::check('secret-1234', $user->password));
    }

    public function test_deux_comptes_ne_peuvent_pas_avoir_la_meme_adresse(): void
    {
        User::factory()->create(['email' => 'a@exemple.com']);

        $this->expectException(QueryException::class);

        User::factory()->create(['email' => 'a@exemple.com']);
    }

    public function test_les_etats_inactif_et_verrouille(): void
    {
        $inactive = User::factory()->inactive()->create();
        $locked = User::factory()->locked()->create();

        $this->assertFalse($inactive->is_active);
        $this->assertSame(5, $locked->failed_login_attempts);
        $this->assertTrue($locked->locked_until->isFuture());
    }

    public function test_un_compte_peut_cumuler_plusieurs_roles(): void
    {
        $user = User::factory()
            ->withRole(RoleName::Teacher)
            ->withRole(RoleName::ClassHead)
            ->create();

        $this->assertTrue($user->hasRole(RoleName::Teacher));
        $this->assertTrue($user->hasRole(RoleName::ClassHead));
        $this->assertFalse($user->hasRole(RoleName::TechnicalAdmin));
    }
}
