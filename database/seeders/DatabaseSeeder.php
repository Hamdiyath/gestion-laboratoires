<?php

namespace Database\Seeders;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentType;
use App\Models\Consumable;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\Laboratory;
use App\Models\User;
use App\Services\IncidentWorkflow;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Demo data: every account uses the password "password".
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(IncidentWorkflow $workflow): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Administrateur', 'email' => 'admin@labo.test']);

        $electrical = Department::factory()->create(['name' => 'Génie électrique', 'code' => 'GE']);
        $civil = Department::factory()->create(['name' => 'Génie civil', 'code' => 'GC']);

        $electronics = Laboratory::factory()->for($electrical)->create(['name' => 'Laboratoire d\'électronique', 'code' => 'LAB-ELN']);
        $machines = Laboratory::factory()->for($electrical)->create(['name' => 'Laboratoire de machines électriques', 'code' => 'LAB-MEL']);
        $materials = Laboratory::factory()->for($civil)->create(['name' => 'Laboratoire de résistance des matériaux', 'code' => 'LAB-RDM']);

        $electricalHead = User::factory()->departmentHead($electrical)->create(['name' => 'Chef Génie électrique', 'email' => 'cd.electrique@labo.test']);
        User::factory()->departmentHead($civil)->create(['name' => 'Chef Génie civil', 'email' => 'cd.civil@labo.test']);

        $electronicsTechnician = User::factory()->labTechnician($electronics)->create(['name' => 'Laborantin électronique', 'email' => 'laborantin.electronique@labo.test']);
        $machinesTechnician = User::factory()->labTechnician($machines)->create(['name' => 'Laborantin machines', 'email' => 'laborantin.machines@labo.test']);
        $materialsTechnician = User::factory()->labTechnician($materials)->create(['name' => 'Laborantin RDM', 'email' => 'laborantin.rdm@labo.test']);

        $electronicsEquipment = Equipment::factory()->count(6)->for($electronics)->create();
        $machinesEquipment = Equipment::factory()->count(6)->for($machines)->create();
        $materialsEquipment = Equipment::factory()->count(6)->for($materials)->create();

        foreach ([$electronics, $machines, $materials] as $laboratory) {
            Consumable::factory()->count(4)->for($laboratory)->create();
            Consumable::factory()->lowStock()->for($laboratory)->create();
        }
        Consumable::factory()->expired()->for($electronics)->create(['name' => 'Solution tampon pH 7', 'category' => 'Solutions chimiques', 'unit' => 'L']);

        $workflow->report($electronicsTechnician, $electronicsEquipment[0], IncidentType::Breakdown, now()->subDays(2), 'L\'écran reste noir à la mise sous tension, le ventilateur tourne.');

        $stolen = $workflow->report($machinesTechnician, $machinesEquipment[0], IncidentType::Theft, now()->subDays(9), 'Constaté manquant à l\'inventaire du lundi matin, après le TP du vendredi.');
        $workflow->start($stolen, $machinesTechnician, 'Signalé au service de sécurité.');

        $repaired = $workflow->report($electronicsTechnician, $electronicsEquipment[1], IncidentType::Breakdown, now()->subDays(15), 'Plus aucun signal en sortie sur la voie 2.');
        $workflow->start($repaired, $electronicsTechnician);
        $workflow->resolve($repaired, $electronicsTechnician, 'Fusible interne remplacé, appareil vérifié sur les deux voies.', EquipmentStatus::InService);

        $closed = $workflow->report($materialsTechnician, $materialsEquipment[0], IncidentType::Breakdown, now()->subDays(30), 'Fuite d\'huile au niveau du vérin.');
        $workflow->resolve($closed, $materialsTechnician, 'Joints du vérin changés par le technicien de maintenance.', EquipmentStatus::InService);
        $workflow->close($closed, $admin);

        $workflow->comment($stolen, $electricalHead, 'Merci de vérifier aussi les armoires du laboratoire voisin.');
    }
}
