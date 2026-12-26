<?php

namespace Tests\Feature;

use App\Models\TpSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TpStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_chef_de_laboratoire_valide_une_seance(): void
    {
        [$session, , $head] = $this->scenario();

        $this->actingAs($head)->post("/tp-sessions/{$session->id}/approval")->assertRedirect();

        $this->assertSame('approved', $session->fresh()->status->value);
    }

    public function test_un_professeur_ne_peut_pas_valider(): void
    {
        [$session, $teacher] = $this->scenario();

        $this->actingAs($teacher)->post("/tp-sessions/{$session->id}/approval")->assertForbidden();
    }

    public function test_une_annulation_exige_un_motif(): void
    {
        [$session, $teacher] = $this->scenario();
        $url = "/tp-sessions/{$session->id}/cancel";

        $this->actingAs($teacher)->post($url)->assertSessionHasErrors('cancelled_reason');
        $this->actingAs($teacher)->post($url, ['cancelled_reason' => 'Coupure de courant'])->assertRedirect();

        $this->assertSame('cancelled', $session->fresh()->status->value);
    }

    public function test_le_rapport_marque_la_seance_realisee(): void
    {
        [$session, $teacher] = $this->scenario();
        $session->update(['status' => 'approved', 'date' => now('Africa/Porto-Novo')->toDateString()]);

        $this->actingAs($teacher)->post("/tp-sessions/{$session->id}/report", ['content' => 'Séance tenue.'])->assertRedirect();

        $this->assertSame('completed', $session->fresh()->status->value);
        $this->actingAs($teacher)->get('/tp-sessions/history')->assertOk()->assertSee('TP-TEST');
    }

    public function test_une_seance_modifiee_doit_etre_validee_de_nouveau(): void
    {
        [$session, $teacher] = $this->scenario();
        $session->update(['status' => 'approved']);
        $teacher->classes()->attach($session->classe_id, ['created_at' => now()]);

        $this->actingAs($teacher)->get("/tp-sessions/{$session->id}/edit")->assertOk();
        $this->actingAs($teacher)->get("/tp-sessions/{$session->id}/duplicate")->assertOk();
        $this->actingAs($teacher)->put("/tp-sessions/{$session->id}", [
            'title' => 'Câblage avancé', 'objective' => 'Réseau local', 'laboratory_id' => $session->laboratory_id,
            'classe_id' => $session->classe_id, 'expected_students' => 20, 'date' => now()->addDays(3)->toDateString(),
            'start_time' => '09:00', 'end_time' => '11:00',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('planned', $session->fresh()->status->value);
    }

    private function scenario(): array
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $department = DB::table('departments')->insertGetId(['name' => 'Génie Électrique', 'code' => 'GE', ...$now]);
        $filiere = DB::table('filieres')->insertGetId(['department_id' => $department, 'name' => 'GEI-IT', 'code' => 'GEI-IT', ...$now]);
        $classe = DB::table('classes')->insertGetId(['filiere_id' => $filiere, 'name' => 'GEI-IT 3', 'code' => 'GEI-IT-3', 'level' => 'Licence 3', ...$now]);
        $lab = DB::table('laboratories')->insertGetId(['department_id' => $department, 'name' => 'Labo Réseau', 'code' => 'LR', ...$now]);

        $teacher = $this->user('teacher', 'prof@example.com', $department);
        $head = $this->user('laboratory_head', 'chef@example.com', $department);
        $head->laboratories()->attach($lab, ['created_at' => now()]);

        $session = TpSession::create([
            'code' => 'TP-TEST', 'laboratory_id' => $lab, 'teacher_id' => $teacher->id,
            'filiere_id' => $filiere, 'classe_id' => $classe, 'title' => 'Câblage', 'objective' => 'Réseau local',
            'date' => now()->addDays(3)->toDateString(), 'start_time' => '08:00:00', 'end_time' => '10:00:00',
            'status' => 'planned', 'created_by' => $teacher->id,
        ]);

        return [$session, $teacher, $head];
    }

    private function user(string $roleName, string $email, int $department): User
    {
        $user = User::forceCreate([
            'name' => 'Test', 'first_name' => $roleName, 'email' => $email, 'password' => 'secret-password',
            'department_id' => $department, 'is_active' => true,
        ]);
        $role = DB::table('roles')->where('name', $roleName)->value('id')
            ?? DB::table('roles')->insertGetId(['name' => $roleName, 'label' => $roleName, 'created_at' => now()]);
        $user->roles()->attach($role, ['created_at' => now()]);

        return $user;
    }
}
