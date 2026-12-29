<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ReportScreensTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_le_chef_ne_voit_que_son_laboratoire(): void
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $department = DB::table('departments')->insertGetId(['name' => 'GE', 'code' => 'GE', ...$now]);
        $mine = DB::table('laboratories')->insertGetId(['department_id' => $department, 'name' => 'Labo A', 'code' => 'LA', ...$now]);
        $other = DB::table('laboratories')->insertGetId(['department_id' => $department, 'name' => 'Labo B', 'code' => 'LB', ...$now]);
        $head = User::factory()->withRole(RoleName::LaboratoryHead)->create(['department_id' => $department]);
        $head->laboratories()->attach($mine, ['created_at' => now()]);

        Equipment::create(['laboratory_id' => $mine, 'name' => 'Oscilloscope', 'inventory_code' => 'A1', 'status' => 'broken']);
        Equipment::create(['laboratory_id' => $other, 'name' => 'Spectrometre', 'inventory_code' => 'B1', 'status' => 'broken']);

        foreach ([route('dashboard'), route('reports.needs'), route('search', ['module' => 'equipment'])] as $url) {
            $this->actingAs($head)->get($url)->assertOk()->assertSee('Oscilloscope')->assertDontSee('Spectrometre');
        }

        $this->actingAs($head)->get(route('search'))->assertOk();
        $this->actingAs($head)->get(route('search', ['module' => 'consumables']))->assertOk();

        Excel::fake();
        $this->actingAs($head)->get(route('reports.needs', ['format' => 'xlsx']))->assertOk();
        Excel::assertDownloaded('etat_de_besoins.xlsx');
        $this->actingAs($head)->get(route('search', ['format' => 'xlsx']))->assertOk();
        Excel::assertDownloaded('consultation.xlsx');
    }

    public function test_le_journal_est_reserve_a_l_administrateur(): void
    {
        $teacher = User::factory()->withRole(RoleName::Teacher)->create();
        $admin = User::factory()->withRole(RoleName::TechnicalAdmin)->create();

        $this->actingAs($teacher)->get(route('admin.audit-logs'))->assertForbidden();
        $this->actingAs($teacher)->get(route('dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.audit-logs'))->assertOk();
    }
}
