<?php

namespace Tests\Feature\Policies;

use App\Models\Department;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Laboratory;
use App\Models\User;
use App\Policies\IncidentPolicy;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IncidentPolicyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Who is asking, relative to the incident's laboratory, and what each ability should answer.
     *
     * @return array<string, array{Closure(Laboratory): User, array{view: bool, handle: bool, review: bool, comment: bool}}>
     */
    public static function actors(): array
    {
        return [
            'administrator' => [
                fn (Laboratory $laboratory) => User::factory()->admin()->create(),
                ['view' => true, 'handle' => true, 'review' => true, 'comment' => true],
            ],
            'technician of the laboratory' => [
                fn (Laboratory $laboratory) => User::factory()->labTechnician($laboratory)->create(),
                ['view' => true, 'handle' => true, 'review' => false, 'comment' => true],
            ],
            'technician of another laboratory' => [
                fn (Laboratory $laboratory) => User::factory()->labTechnician(Laboratory::factory()->create())->create(),
                ['view' => false, 'handle' => false, 'review' => false, 'comment' => false],
            ],
            'head of the department' => [
                fn (Laboratory $laboratory) => User::factory()->departmentHead($laboratory->department)->create(),
                ['view' => true, 'handle' => false, 'review' => true, 'comment' => true],
            ],
            'head of another department' => [
                fn (Laboratory $laboratory) => User::factory()->departmentHead(Department::factory()->create())->create(),
                ['view' => false, 'handle' => false, 'review' => false, 'comment' => false],
            ],
        ];
    }

    /**
     * @param  Closure(Laboratory): User  $makeUser
     * @param  array{view: bool, handle: bool, review: bool, comment: bool}  $expected
     */
    #[DataProvider('actors')]
    public function test_grants_each_ability_according_to_the_role_and_laboratory(Closure $makeUser, array $expected): void
    {
        $laboratory = Laboratory::factory()->create();
        $incident = Incident::factory()->for(Equipment::factory()->for($laboratory))->create();
        $user = $makeUser($laboratory);

        foreach ($expected as $ability => $allowed) {
            $this->assertSame($allowed, $user->can($ability, $incident), "Ability [{$ability}]");
        }
    }

    public function test_hides_incidents_of_other_laboratories_as_not_found(): void
    {
        $incident = Incident::factory()->create();
        $outsider = User::factory()->labTechnician(Laboratory::factory()->create())->create();

        $response = (new IncidentPolicy)->view($outsider, $incident);

        $this->assertSame(404, $response->status());
    }
}
