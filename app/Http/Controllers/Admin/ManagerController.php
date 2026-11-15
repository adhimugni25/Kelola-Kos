<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ManagerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        return view('admin.managers.index', [
            'search' => $search,
            'managers' => User::query()
                ->where('role', UserRole::Manager)
                ->with('kosts')
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('kosts', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                }))
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'kosts' => Kost::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.managers.form', [
            'manager' => new User,
            'kosts' => Kost::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(10)->letters()->numbers()],
            'kosts' => ['nullable', 'array'],
            'kosts.*' => ['integer', Rule::exists('kosts', 'id')],
        ]);

        $manager = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => UserRole::Manager,
        ]);

        $manager->kosts()->sync($data['kosts'] ?? []);

        return redirect()
            ->route('admin.managers.index')
            ->with('status', 'Akun pengelola dibuat.');
    }

    public function edit(User $manager): View
    {
        abort_unless($manager->role === UserRole::Manager, 404);

        return view('admin.managers.form', [
            'manager' => $manager->load('kosts'),
            'kosts' => Kost::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $manager): RedirectResponse
    {
        abort_unless($manager->role === UserRole::Manager, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($manager->id),
            ],
            'kosts' => ['nullable', 'array'],
            'kosts.*' => ['integer', Rule::exists('kosts', 'id')],
        ]);

        $manager->update([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        $manager->kosts()->sync($data['kosts'] ?? []);

        return redirect()
            ->route('admin.managers.index')
            ->with('status', 'Akun pengelola diperbarui.');
    }
}
