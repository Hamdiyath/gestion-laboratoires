<?php

namespace Tests\Feature\Registration;

use App\Enums\RoleName;
use App\Models\Department;
use App\Models\Filiere;
use App\Models\RegistryEntry;
use App\Models\User;
use App\Notifications\RegistrationOpenNotification;
use App\Notifications\RegistrationOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'prof@exemple.com';

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $department = Department::create(['name' => 'Génie électrique', 'code' => 'GE']);
        Filiere::create(['department_id' => $department->id, 'name' => 'Électronique', 'code' => 'ELN']);
    }

    private function admin(): User
    {
        return User::factory()->withRole(RoleName::TechnicalAdmin)->create();
    }

    /** Fabrique un vrai fichier .xlsx et l'importe. */
    private function import(array $rows)
    {
        $path = tempnam(sys_get_temp_dir(), 'liste');
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['nom', 'prenom', 'email', 'telephone', 'departement', 'filieres', 'classes']));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return $this->actingAs($this->admin())->post(route('admin.registry.store'), [
            'file' => new UploadedFile($path, 'liste.xlsx', null, null, true),
        ]);
    }

    private function row(string $email = self::EMAIL, string $filiere = 'ELN'): array
    {
        return ['Dossou', 'Afi', $email, '0197000000', 'GE', $filiere, ''];
    }

    /** Importe la liste, demande un code et le renvoie. */
    private function code(): string
    {
        $this->import([$this->row()]);
        $this->app['auth']->logout();
        $this->post(route('registration.send'), ['email' => self::EMAIL]);

        $code = '';
        Notification::assertSentOnDemand(RegistrationOtpNotification::class, function ($notification) use (&$code) {
            $code = $notification->code;

            return true;
        });

        return $code;
    }

    private function complete(string $code)
    {
        return $this->post(route('registration.store'), [
            'email' => self::EMAIL,
            'code' => $code,
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
        ]);
    }

    public function test_l_import_remplit_la_liste_sans_creer_de_compte(): void
    {
        $this->import([$this->row()])->assertSessionHas('status');

        $this->assertDatabaseHas('registry_entries', ['email' => self::EMAIL, 'user_id' => null]);
        $this->assertDatabaseMissing('users', ['email' => self::EMAIL]);
        Notification::assertSentOnDemand(RegistrationOpenNotification::class);
    }

    public function test_une_ligne_invalide_rejette_tout_le_fichier(): void
    {
        $this->import([$this->row(), $this->row('autre@exemple.com', 'XXX')])->assertSessionHasErrors('file');

        $this->assertSame(0, RegistryEntry::count());
    }

    public function test_une_adresse_hors_liste_recoit_la_meme_reponse_sans_code(): void
    {
        $this->post(route('registration.send'), ['email' => 'inconnu@exemple.com'])
            ->assertRedirect(route('registration.verify'))
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_le_bon_code_cree_le_compte_professeur(): void
    {
        $this->complete($this->code())->assertRedirect(route('login'));

        $user = User::where('email', self::EMAIL)->firstOrFail();

        $this->assertTrue($user->hasRole(RoleName::Teacher));
        $this->assertFalse($user->must_change_password);
        $this->assertSame(1, $user->filieres()->count());
    }

    public function test_cinq_codes_faux_bloquent_meme_le_bon_code(): void
    {
        $code = $this->code();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->complete($wrong)->assertSessionHasErrors('code');
        }

        $this->complete($code)->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('users', ['email' => self::EMAIL]);
    }

    public function test_un_code_expire_apres_cinq_minutes(): void
    {
        $code = $this->code();

        $this->travel(6)->minutes();

        $this->complete($code)->assertSessionHasErrors('code');
    }
}
