<?php

namespace Tests\Feature\Accounts;

use App\Enums\RoleName;
use App\Models\ActionLog;
use App\Models\Department;
use App\Models\Filiere;
use App\Models\Laboratory;
use App\Models\User;
use App\Notifications\AccountInvitationNotification;
use App\Services\Accounts\AccountService;
use App\Services\Auth\PasswordLinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
    }

    private function admin(): User
    {
        return User::factory()->withRole(RoleName::TechnicalAdmin)->create();
    }

    private function department(string $code = 'GE', bool $active = true): Department
    {
        return Department::create(['name' => 'Département '.$code, 'code' => $code, 'is_active' => $active]);
    }

    private function laboratory(Department $department, string $code = 'L1'): Laboratory
    {
        return Laboratory::create(['department_id' => $department->id, 'name' => 'Labo '.$code, 'code' => $code]);
    }

    private function filiere(Department $department, string $code = 'ELN'): Filiere
    {
        return Filiere::create(['department_id' => $department->id, 'name' => 'Filière '.$code, 'code' => $code]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Dossou',
            'first_name' => 'Afi',
            'email' => 'afi.dossou@exemple.com',
            'phone' => '+22997000000',
            'roles' => [RoleName::TechnicalAdmin->value],
        ], $overrides);
    }

    private function identity(User $user, array $extra = []): array
    {
        return array_merge([
            'name' => $user->name,
            'first_name' => $user->first_name,
            'email' => $user->email,
            'phone' => $user->phone,
        ], $extra);
    }

    public function test_un_administrateur_cree_un_chef_de_laboratoire_et_l_invitation_part(): void
    {
        $admin = $this->admin();
        $department = $this->department();
        $laboratory = $this->laboratory($department);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->payload([
                'email' => 'Chef.Labo@Exemple.com',
                'roles' => [RoleName::LaboratoryHead->value],
                'department_id' => $department->id,
                'laboratory_ids' => [$laboratory->id],
            ]))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $user = User::where('email', 'chef.labo@exemple.com')->firstOrFail();

        $this->assertTrue($user->is_active);
        $this->assertTrue($user->must_change_password);
        $this->assertSame($admin->id, $user->created_by);
        $this->assertTrue($user->hasRole(RoleName::LaboratoryHead));
        $this->assertSame([$laboratory->id], $user->laboratories()->pluck('laboratories.id')->map(fn ($id) => (int) $id)->all());

        Notification::assertSentTo($user, AccountInvitationNotification::class);
    }

    public function test_un_professeur_ne_peut_pas_creer_de_compte(): void
    {
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();

        $this->actingAs($teacher)->post(route('admin.users.store'), $this->payload())->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'afi.dossou@exemple.com']);
    }

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        $this->post(route('admin.users.store'), $this->payload())->assertRedirect(route('login'));
    }

    public function test_une_adresse_deja_utilisee_est_refusee_sans_tenir_compte_de_la_casse(): void
    {
        User::factory()->create(['email' => 'afi.dossou@exemple.com']);

        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload(['email' => 'AFI.Dossou@exemple.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_les_messages_de_validation_sont_en_francais(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), [])
            ->assertSessionHasErrors(['name' => 'Le champ nom est obligatoire.']);
    }

    public function test_un_chef_de_laboratoire_doit_avoir_un_laboratoire(): void
    {
        $department = $this->department();

        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload([
                'roles' => [RoleName::LaboratoryHead->value],
                'department_id' => $department->id,
            ]))
            ->assertSessionHasErrors('laboratory_ids');
    }

    public function test_un_laboratoire_d_un_autre_departement_est_refuse(): void
    {
        $department = $this->department('GE');
        $laboratoryElsewhere = $this->laboratory($this->department('GC'), 'LC1');

        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload([
                'roles' => [RoleName::LaboratoryHead->value],
                'department_id' => $department->id,
                'laboratory_ids' => [$laboratoryElsewhere->id],
            ]))
            ->assertSessionHasErrors('laboratory_ids');

        $this->assertDatabaseMissing('users', ['email' => 'afi.dossou@exemple.com']);
    }

    public function test_un_professeur_doit_avoir_une_filiere_ou_une_classe(): void
    {
        $department = $this->department();

        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload([
                'roles' => [RoleName::Teacher->value],
                'department_id' => $department->id,
            ]))
            ->assertSessionHasErrors('filiere_ids');
    }

    public function test_un_administrateur_technique_seul_n_a_pas_de_departement(): void
    {
        $department = $this->department();

        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload(['department_id' => $department->id]))
            ->assertSessionHasErrors('department_id');
    }

    public function test_un_role_inconnu_est_refuse(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload(['roles' => ['super_admin']]))
            ->assertSessionHasErrors('roles.0');
    }

    public function test_un_chef_de_departement_devient_le_chef_de_son_departement(): void
    {
        $department = $this->department();

        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload([
                'roles' => [RoleName::DepartmentHead->value],
                'department_id' => $department->id,
            ]))
            ->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'afi.dossou@exemple.com')->firstOrFail();

        $this->assertSame($user->id, (int) $department->fresh()->head_id);
    }

    public function test_un_departement_n_a_qu_un_seul_chef(): void
    {
        $department = $this->department();
        $current = User::factory()->withRole(RoleName::DepartmentHead)->create(['department_id' => $department->id]);
        $department->update(['head_id' => $current->id]);

        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload([
                'roles' => [RoleName::DepartmentHead->value],
                'department_id' => $department->id,
            ]))
            ->assertSessionHasErrors('department_id');

        $this->assertDatabaseMissing('users', ['email' => 'afi.dossou@exemple.com']);
        $this->assertSame($current->id, (int) $department->fresh()->head_id);
    }

    public function test_l_echec_de_l_envoi_n_annule_pas_la_creation(): void
    {
        $this->mock(PasswordLinkService::class, function ($mock) {
            $mock->shouldReceive('sendInvitation')->andThrow(new RuntimeException('SMTP indisponible'));
        });

        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload())
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('users', ['email' => 'afi.dossou@exemple.com']);
    }

    public function test_la_creation_est_journalisee_sans_donnee_personnelle(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.store'), $this->payload());

        $log = ActionLog::where('action', 'account.created')->firstOrFail();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(['technical_admin'], $log->after_values['roles']);
        $this->assertStringNotContainsString('afi.dossou@exemple.com', json_encode($log->toArray()));
    }

    public function test_la_modification_met_a_jour_le_compte_et_le_journal(): void
    {
        $department = $this->department();
        $first = $this->laboratory($department, 'L1');
        $second = $this->laboratory($department, 'L2');
        $user = User::factory()->withRole(RoleName::LaboratoryHead)->create(['department_id' => $department->id, 'name' => 'Ancien']);
        $user->laboratories()->attach($first->id);

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $user), $this->identity($user, [
                'name' => 'Nouveau',
                'roles' => [RoleName::LaboratoryHead->value],
                'department_id' => $department->id,
                'laboratory_ids' => [$second->id],
            ]))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame('Nouveau', $user->fresh()->name);
        $this->assertSame([$second->id], $user->laboratories()->pluck('laboratories.id')->map(fn ($id) => (int) $id)->all());

        $log = ActionLog::where('action', 'account.updated')->firstOrFail();
        $this->assertSame([$first->id], $log->before_values['laboratory_ids']);
        $this->assertSame([$second->id], $log->after_values['laboratory_ids']);
        $this->assertSame(['name'], $log->after_values['changed_fields']);
        $this->assertStringNotContainsString($user->email, json_encode($log->toArray()));
    }

    public function test_on_ne_modifie_pas_son_propre_role(): void
    {
        $admin = $this->admin();
        $department = $this->department();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), $this->identity($admin, [
                'roles' => [RoleName::TechnicalAdmin->value, RoleName::DepartmentHead->value],
                'department_id' => $department->id,
            ]))
            ->assertSessionHasErrors('roles');

        $this->assertFalse($admin->fresh()->hasRole(RoleName::DepartmentHead));
    }

    public function test_on_peut_modifier_ses_propres_coordonnees(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), $this->identity($admin, [
                'name' => 'Nouveau nom',
                'roles' => [RoleName::TechnicalAdmin->value],
            ]))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame('Nouveau nom', $admin->fresh()->name);
    }

    public function test_un_chef_de_departement_ne_perd_pas_son_departement_sans_remplacant(): void
    {
        $department = $this->department();
        $filiere = $this->filiere($department);
        $head = User::factory()->withRole(RoleName::DepartmentHead)->create(['department_id' => $department->id]);
        $department->update(['head_id' => $head->id]);

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $head), $this->identity($head, [
                'roles' => [RoleName::Teacher->value],
                'department_id' => $department->id,
                'filiere_ids' => [$filiere->id],
            ]))
            ->assertSessionHasErrors('roles');

        $this->assertTrue($head->fresh()->hasRole(RoleName::DepartmentHead));
        $this->assertSame($head->id, (int) $department->fresh()->head_id);
    }

    public function test_la_desactivation_ferme_les_acces_et_la_reactivation_les_rend(): void
    {
        $admin = $this->admin();
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();

        DB::table('sessions')->insert(['id' => 'session-a-fermer', 'user_id' => $teacher->id, 'payload' => 'x', 'last_activity' => time()]);
        $teacher->createToken('api');

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $teacher), ['is_active' => 0])
            ->assertRedirect(route('admin.users.index'));

        $this->assertFalse($teacher->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['user_id' => $teacher->id]);
        $this->assertSame(0, $teacher->tokens()->count());
        $this->assertDatabaseHas('action_logs', ['action' => 'account.deactivated', 'user_id' => $admin->id]);

        $this->actingAs($admin)->patch(route('admin.users.status', $teacher), ['is_active' => 1]);

        $this->assertTrue($teacher->fresh()->is_active);
        $this->assertDatabaseHas('action_logs', ['action' => 'account.activated']);
    }

    public function test_le_dernier_administrateur_ne_peut_pas_etre_desactive(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $admin), ['is_active' => 0])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_le_dernier_administrateur_ne_peut_pas_perdre_son_role(): void
    {
        $admin = $this->admin();
        $department = $this->department();
        $other = User::factory()->withRole(RoleName::Teacher)->create(['department_id' => $department->id]);

        $this->expectException(ValidationException::class);

        app(AccountService::class)->update($admin, $this->identity($admin, [
            'roles' => [RoleName::Teacher->value],
            'department_id' => $department->id,
        ]), $other);
    }

    public function test_une_invitation_peut_etre_renvoyee_tant_que_le_compte_ne_s_est_pas_connecte(): void
    {
        $user = User::factory()->withRole(RoleName::Teacher)->create(['last_login_at' => null]);

        $this->actingAs($this->admin())
            ->post(route('admin.users.invitation', $user))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, AccountInvitationNotification::class);
    }

    public function test_une_invitation_n_est_pas_renvoyee_a_un_compte_deja_connecte(): void
    {
        $user = User::factory()->withRole(RoleName::Teacher)->create(['last_login_at' => now()]);

        $this->actingAs($this->admin())
            ->post(route('admin.users.invitation', $user))
            ->assertSessionHasErrors('invitation');

        Notification::assertNothingSent();
    }
}
