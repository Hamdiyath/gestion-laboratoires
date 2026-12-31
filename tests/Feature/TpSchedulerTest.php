<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Tp\TpScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TpSchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_seance_libre_est_programmee(): void
    {
        $session = app(TpScheduler::class)->schedule($this->data(), $this->teacher);

        $this->assertStringStartsWith('TP-', $session->code);
    }

    public function test_un_chevauchement_est_refuse(): void
    {
        $data = $this->data();
        app(TpScheduler::class)->schedule($data, $this->teacher);

        $this->expectException(ValidationException::class);
        app(TpScheduler::class)->schedule([...$data, 'start_time' => '09:00', 'end_time' => '11:00'], $this->teacher);
    }

    public function test_une_seance_trop_courte_est_refusee(): void
    {
        $this->expectException(ValidationException::class);
        app(TpScheduler::class)->schedule([...$this->data(), 'end_time' => '08:15'], $this->teacher);
    }

    private int $teacher;

    private function data(): array
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $department = DB::table('departments')->insertGetId(['name' => 'Génie Électrique', 'code' => 'GE', ...$now]);
        $filiere = DB::table('filieres')->insertGetId(['department_id' => $department, 'name' => 'GEI-IT', 'code' => 'GEI-IT', ...$now]);

        $this->teacher = User::forceCreate([
            'name' => 'Test', 'first_name' => 'Prof', 'email' => 'prof@example.com', 'password' => 'secret-password',
        ])->id;

        return [
            'laboratory_id' => DB::table('laboratories')->insertGetId(['department_id' => $department, 'name' => 'Labo Réseau', 'code' => 'LR', ...$now]),
            'teacher_id' => $this->teacher,
            'filiere_id' => $filiere,
            'classe_id' => DB::table('classes')->insertGetId(['filiere_id' => $filiere, 'name' => 'GEI-IT 3', 'code' => 'GEI-IT-3', 'level' => 'Licence 3', ...$now]),
            'title' => 'Câblage réseau',
            'objective' => 'Monter un réseau local.',
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '10:00',
        ];
    }
}
