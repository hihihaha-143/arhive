<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return User::query()->orderBy('id')->get(['id', 'name', 'login', 'is_admin', 'is_active', 'created_at'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'login' => $user->login,
                'is_admin' => $user->is_admin,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at?->format('d.m.Y'),
            ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'login' => ['required', 'string', 'max:64', 'unique:users,login'],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['boolean'],
        ], [
            'login.unique' => 'Такой логин уже занят.',
            'password.min' => 'Пароль должен быть не короче 8 символов.',
        ]);

        User::create([
            ...$data,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'is_admin' => true,
        ]);

        return back()->with('success', 'Пользователь создан.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'login' => ['required', 'string', 'max:64', Rule::unique('users', 'login')->ignore($user->id)],
            'is_active' => ['boolean'],
        ]);

        // Нельзя выключить последнего активного администратора.
        if ($user->is_admin && $user->is_active && ! ($data['is_active'] ?? true) && User::where('is_active', true)->count() <= 1) {
            return back()->with('error', 'Нельзя отключить последнего активного пользователя.');
        }

        $user->update([
            'name' => $data['name'],
            'login' => $data['login'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return back()->with('success', 'Пользователь сохранён.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ], [
            'password.min' => 'Пароль должен быть не короче 8 символов.',
        ]);

        $user->update(['password' => $data['password']]);

        return back()->with('success', 'Пароль изменён.');
    }
}
