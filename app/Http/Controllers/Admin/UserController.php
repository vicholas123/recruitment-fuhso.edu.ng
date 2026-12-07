<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => User::orderBy('name')->paginate(25)]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => UserRole::Admin, 'is_active' => true, 'permissions' => User::defaultPermissions()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            ...$this->permissionRules(),
        ]);

        User::create([...$data, 'permissions' => $this->permissionsFrom($request), 'is_active' => true]);

        return redirect()->route('admin.users.index')->with('success', 'Staff account created.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['nullable', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            ...$this->permissionRules(),
        ]);

        $data['permissions'] = $this->permissionsFrom($request);
        $isSelf = $user->is($request->user());
        $data['is_active'] = $isSelf ? true : $request->boolean('is_active');

        if ($isSelf) {
            $data['role'] = $user->role->value;
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'Staff account updated.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function permissionRules(): array
    {
        return [
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(User::allPermissions())],
        ];
    }

    /**
     * @return list<string>
     */
    private function permissionsFrom(Request $request): array
    {
        $chosen = (array) $request->input('permissions', []);
        $areas = array_map(fn (string $permission) => explode('.', $permission)[0], $chosen);

        return array_values(array_filter(
            User::allPermissions(),
            fn (string $permission) => in_array($permission, $chosen, true) || in_array(str_replace('.view', '', $permission), $areas, true) && str_ends_with($permission, '.view'),
        ));
    }
}
