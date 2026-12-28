<?php

namespace App\Http\Controllers\Accounts;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounts\SaveUserRequest;
use App\Models\Classe;
use App\Models\Department;
use App\Models\Filiere;
use App\Models\Laboratory;
use App\Models\User;
use App\Services\Accounts\AccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', Rule::enum(RoleName::class)],
            'department_id' => ['nullable', 'integer'],
            'laboratory_id' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'in:0,1'],
            'per_page' => ['nullable', 'integer', 'in:25,50,100'],
        ]);

        $users = User::query()
            ->with(['roles', 'department'])
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.addcslashes(mb_strtolower($term), '\\%_').'%';

                $query->where(function ($query) use ($like) {
                    foreach (['name', 'first_name', 'email'] as $column) {
                        $query->orWhereRaw("lower($column) like ? escape '\\'", [$like]);
                    }
                });
            })
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->whereHas('roles', fn ($q) => $q->where('roles.name', $role)))
            ->when($filters['department_id'] ?? null, fn ($query, $id) => $query->where('department_id', $id))
            ->when($filters['laboratory_id'] ?? null, fn ($query, $id) => $query->whereHas('laboratories', fn ($q) => $q->where('laboratories.id', $id)))
            ->when(isset($filters['is_active']), fn ($query) => $query->where('is_active', (bool) $filters['is_active']))
            ->orderBy('name')
            ->orderBy('first_name')
            ->paginate($filters['per_page'] ?? 25)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
        ] + $this->options());
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'action' => route('admin.users.store'),
            'method' => 'POST',
        ] + $this->options());
    }

    public function store(SaveUserRequest $request, AccountService $accounts): RedirectResponse
    {
        $user = $accounts->create($request->validated(), $request->user());

        $sent = $accounts->invite($user);

        return redirect()->route('admin.users.index')->with(
            $sent ? 'status' : 'warning',
            $sent
                ? 'Compte créé. Une invitation vient d\'être envoyée à la personne.'
                : 'Compte créé, mais l\'e-mail n\'a pas pu partir. Utilisez « Renvoyer l\'invitation » plus tard.',
        );
    }

    public function edit(User $user): View
    {
        return view('admin.users.create', [
            'user' => $user,
            'values' => [
                'name' => $user->name,
                'first_name' => $user->first_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'roles' => $user->roles()->pluck('roles.name')->all(),
                'department_id' => $user->department_id,
                'laboratory_ids' => $user->laboratories()->pluck('laboratories.id')->all(),
                'filiere_ids' => $user->filieres()->pluck('filieres.id')->all(),
                'classe_ids' => $user->classes()->pluck('classes.id')->all(),
            ],
            'action' => route('admin.users.update', $user),
            'method' => 'PUT',
        ] + $this->options());
    }

    public function update(SaveUserRequest $request, User $user, AccountService $accounts): RedirectResponse
    {
        $accounts->update($user, $request->validated(), $request->user());

        return redirect()->route('admin.users.index')->with('status', 'Compte modifié.');
    }

    public function status(Request $request, User $user, AccountService $accounts): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);

        $active = $request->boolean('is_active');

        $accounts->setActive($user, $active, $request->user());

        return redirect()->route('admin.users.index')->with('status', $active ? 'Compte réactivé.' : 'Compte désactivé.');
    }

    public function invitation(User $user, AccountService $accounts): RedirectResponse
    {
        $sent = $accounts->resendInvitation($user);

        return back()->with(
            $sent ? 'status' : 'warning',
            $sent ? 'Invitation renvoyée.' : 'L\'e-mail n\'a pas pu partir. Réessayez plus tard.',
        );
    }

    /**
     * Listes pour les formulaires et les filtres : [identifiant => libellé].
     */
    private function options(): array
    {
        return [
            'roles' => collect(RoleName::cases())->mapWithKeys(fn (RoleName $role) => [$role->value => $role->label()])->all(),
            'departments' => Department::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'laboratories' => Laboratory::where('is_active', true)->orderBy('name')->get()
                ->mapWithKeys(fn (Laboratory $laboratory) => [$laboratory->id => $laboratory->name.' ('.$laboratory->code.')'])->all(),
            'filieres' => Filiere::where('is_active', true)->orderBy('name')->get()
                ->mapWithKeys(fn (Filiere $filiere) => [$filiere->id => $filiere->name.' ('.$filiere->code.')'])->all(),
            'classes' => Classe::where('is_active', true)->orderBy('name')->get()
                ->mapWithKeys(fn (Classe $classe) => [$classe->id => $classe->name.' ('.$classe->code.')'])->all(),
        ];
    }
}
