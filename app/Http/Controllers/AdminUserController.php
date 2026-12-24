<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $roleFilter = (string) $request->query('role', '');
        $query = User::query()->orderBy('id');
        if ($roleFilter !== '' && UserRole::tryFrom($roleFilter) !== null) {
            $query->where('role', $roleFilter);
        }

        return view('admin.users', [
            'users' => $query->get(),
            'roles' => UserRole::cases(),
            'roleFilter' => $roleFilter,
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $newRole = UserRole::from($validated['role']);

        if ($user->id === $request->user()->id && $newRole !== UserRole::Admin) {
            $otherAdmins = User::where('role', UserRole::Admin->value)->where('id', '!=', $user->id)->count();
            if ($otherAdmins === 0) {
                return back()->withErrors(['role' => 'Tidak dapat menurunkan role Admin terakhir.']);
            }
        }

        $user->update(['role' => $newRole]);

        return back()->with('status', "Role {$user->name} diperbarui menjadi {$newRole->label()}.");
    }
}
