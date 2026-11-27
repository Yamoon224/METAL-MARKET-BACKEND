<?php

namespace App\Modules\Staff\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class StaffService
{
    /**
     * @return Collection<int, User>
     */
    public function all(): Collection
    {
        return User::with('roles')->orderBy('name')->get();
    }

    /**
     * @param  array{name: string, email: string, password: string, role: string, is_active?: bool}  $data
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_active' => $data['is_active'] ?? true,
            ]);
            $user->syncRoles([$data['role']]);

            return $user->load('roles');
        });
    }

    /**
     * @param  array{name?: string, email?: string, password?: string|null, role?: string, is_active?: bool}  $data
     */
    public function update(User $actor, User $user, array $data): User
    {
        $demoting = isset($data['role']) && ! $this->willBeAdmin($data['role']) && $user->hasRole('admin');
        $deactivating = array_key_exists('is_active', $data) && ! $data['is_active'] && $user->is_active;

        if ($actor->is($user) && ($demoting || $deactivating)) {
            $this->fail('Vous ne pouvez pas vous rétrograder ou vous désactiver vous-même.');
        }

        if (($demoting || $deactivating) && $this->isLastActiveAdmin($user)) {
            $this->fail('Impossible de modifier le dernier administrateur actif.');
        }

        $revokeSessions = $deactivating
            || ! empty($data['password'])
            || (isset($data['email']) && $data['email'] !== $user->email)
            || (isset($data['role']) && ! $user->hasRole($data['role']));

        return DB::transaction(function () use ($actor, $user, $data, $revokeSessions) {
            $attributes = collect($data)->only(['name', 'email', 'is_active'])->all();
            if (! empty($data['password'])) {
                $attributes['password'] = $data['password'];
            }
            $user->update($attributes);

            if (isset($data['role'])) {
                $user->syncRoles([$data['role']]);
            }

            if ($revokeSessions) {
                $this->revokeTokens($actor, $user);
            }

            return $user->load('roles');
        });
    }

    public function delete(User $actor, User $user): void
    {
        if ($actor->is($user)) {
            $this->fail('Vous ne pouvez pas supprimer votre propre compte.');
        }

        if ($this->isLastActiveAdmin($user)) {
            $this->fail('Impossible de supprimer le dernier administrateur actif.');
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });
    }

    private function revokeTokens(User $actor, User $user): void
    {
        $currentToken = $actor->is($user) ? $actor->currentAccessToken() : null;

        $user->tokens()
            ->when(
                $currentToken instanceof PersonalAccessToken,
                fn ($query) => $query->where('id', '!=', $currentToken->id),
            )
            ->delete();
    }

    private function willBeAdmin(string $role): bool
    {
        return $role === 'admin';
    }

    private function isLastActiveAdmin(User $user): bool
    {
        if (! $user->hasRole('admin') || ! $user->is_active) {
            return false;
        }

        return User::role('admin')->where('is_active', true)->where('id', '!=', $user->id)->doesntExist();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['staff' => [$message]]);
    }
}
