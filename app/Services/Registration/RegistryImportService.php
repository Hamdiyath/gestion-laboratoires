<?php

namespace App\Services\Registration;

use App\Models\Classe;
use App\Models\Department;
use App\Models\Filiere;
use App\Models\RegistryEntry;
use App\Models\User;
use App\Notifications\RegistrationOpenNotification;
use App\Services\Audit\ActionLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

/** Import de la liste officielle : tout le fichier est accepté, ou rien. */
class RegistryImportService
{
    public const COLUMNS = ['nom', 'prenom', 'email', 'telephone', 'departement', 'filieres', 'classes'];

    private const MAX_ROWS = 1000;

    public function __construct(private ActionLogger $logger) {}

    /**
     * Vérifie puis enregistre le fichier, et prévient les nouvelles personnes.
     *
     * @return array{created:int, updated:int, mail_failures:int}
     */
    public function import(string $path, User $actor): array
    {
        $rows = $this->validatedRows($this->read($path));

        [$new, $updated] = DB::transaction(function () use ($rows, $actor) {
            $new = [];
            $updated = 0;

            foreach ($rows as $data) {
                $entry = RegistryEntry::firstOrNew(['email' => $data['email']]);
                $exists = $entry->exists;
                $entry->fill($data + ['imported_by' => $actor->id])->save();
                $exists ? $updated++ : $new[] = $entry->email;
            }

            $this->logger->record('registry.imported', 'users', after: ['created' => count($new), 'updated' => $updated], critical: true);

            return [$new, $updated];
        });

        // Les e-mails partent après l'enregistrement : une panne d'envoi n'annule pas l'import.
        $failures = 0;

        foreach ($new as $email) {
            try {
                Notification::route('mail', $email)->notify(new RegistrationOpenNotification);
            } catch (Throwable $e) {
                report($e);
                $failures++;
            }
        }

        return ['created' => count($new), 'updated' => $updated, 'mail_failures' => $failures];
    }

    /**
     * Lit la première feuille et renvoie [numéro de ligne => valeurs par colonne].
     */
    private function read(string $path): array
    {
        $reader = new Reader;
        $rows = [];
        $header = null;
        $line = 0;

        try {
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $line++;
                    $cells = array_map(fn ($value) => is_scalar($value) ? trim((string) $value) : '', $row->toArray());

                    if ($header === null) {
                        $header = array_map('mb_strtolower', $cells);
                        $missing = array_diff(self::COLUMNS, $header);

                        if ($missing !== []) {
                            $this->fail(['Colonnes manquantes : '.implode(', ', $missing).'.']);
                        }

                        continue;
                    }

                    if (implode('', $cells) === '') {
                        continue;
                    }

                    $values = [];

                    foreach (self::COLUMNS as $column) {
                        $values[$column] = $cells[array_search($column, $header, true)] ?? '';
                    }

                    $rows[$line] = $values;

                    if (count($rows) > self::MAX_ROWS) {
                        $this->fail(['Le fichier dépasse '.self::MAX_ROWS.' lignes.']);
                    }
                }

                break;
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            $this->fail(['Le fichier est illisible : utilisez un fichier .xlsx.']);
        } finally {
            $reader->close();
        }

        if ($rows === []) {
            $this->fail(['Le fichier ne contient aucune ligne.']);
        }

        return $rows;
    }

    /**
     * Contrôle chaque ligne et traduit les codes en identifiants.
     */
    private function validatedRows(array $rows): array
    {
        $errors = [];
        $valid = [];
        $seen = [];

        foreach ($rows as $line => $row) {
            $row['email'] = mb_strtolower($row['email']);

            $validator = Validator::make($row, [
                'nom' => ['required', 'max:100'],
                'prenom' => ['required', 'max:100'],
                'email' => ['required', 'email', 'max:190'],
                'telephone' => ['nullable', 'max:30'],
                'departement' => ['required'],
            ]);

            $problems = $validator->errors()->all();

            if (isset($seen[$row['email']])) {
                $problems[] = 'E-mail en double (déjà en ligne '.$seen[$row['email']].').';
            }

            $seen[$row['email']] = $line;

            $department = Department::where('code', mb_strtoupper($row['departement']))->where('is_active', true)->first();
            $filiereIds = [];
            $classeIds = [];

            if ($department === null) {
                $problems[] = 'Département inconnu ou désactivé.';
            } else {
                foreach ($this->codes($row['filieres']) as $code) {
                    $id = Filiere::where('code', $code)->where('department_id', $department->id)->where('is_active', true)->value('id');
                    $id ? $filiereIds[] = $id : $problems[] = 'Filière '.$code.' absente de ce département.';
                }

                foreach ($this->codes($row['classes']) as $code) {
                    $id = Classe::where('code', $code)->where('is_active', true)
                        ->whereHas('filiere', fn ($query) => $query->where('department_id', $department->id))
                        ->value('id');
                    $id ? $classeIds[] = $id : $problems[] = 'Classe '.$code.' absente de ce département.';
                }
            }

            if ($this->codes($row['filieres']) === [] && $this->codes($row['classes']) === []) {
                $problems[] = 'Indiquez au moins une filière ou une classe.';
            }

            foreach ($problems as $problem) {
                $errors[] = 'Ligne '.$line.' : '.$problem;
            }

            if ($problems === []) {
                $valid[] = [
                    'email' => $row['email'],
                    'name' => $row['nom'],
                    'first_name' => $row['prenom'],
                    'phone' => $row['telephone'] ?: null,
                    'department_id' => $department->id,
                    'filiere_ids' => $filiereIds,
                    'classe_ids' => $classeIds,
                ];
            }
        }

        if ($errors !== []) {
            $this->fail($errors);
        }

        return $valid;
    }

    /** Découpe « ELN1; ELN2 » en liste de codes. */
    private function codes(string $value): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn ($code) => mb_strtoupper(trim($code)),
            explode(';', $value),
        ))));
    }

    private function fail(array $messages): never
    {
        throw ValidationException::withMessages(['file' => $messages]);
    }
}
