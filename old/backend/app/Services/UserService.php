<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

class UserService extends BaseService
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function create(array $data): User
    {
        $data['password'] = Hash::make($data['password']);
        $data['uuid'] = (string) Str::uuid();
        
        return parent::create($data);
    }

    public function update(Model $model, array $data): bool
    {
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
        
        return parent::update($model, $data);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->model->where('email', $email)->first();
    }

    public function findByPhone(string $phone): ?User
    {
        return $this->model->where('phone', $phone)->first();
    }

    public function activate(User $user): bool
    {
        return $this->update($user, ['status' => 'active']);
    }

    public function deactivate(User $user): bool
    {
        return $this->update($user, ['status' => 'inactive']);
    }

    public function suspend(User $user): bool
    {
        return $this->update($user, ['status' => 'suspended']);
    }

    public function enableTwoFactor(User $user): bool
    {
        return $this->update($user, ['two_factor_enabled' => true]);
    }

    public function disableTwoFactor(User $user): bool
    {
        return $this->update($user, ['two_factor_enabled' => false]);
    }

    public function assignRole(User $user, string $role): bool
    {
        return $user->assignRole($role);
    }

    public function removeRole(User $user, string $role): bool
    {
        return $user->removeRole($role);
    }

    public function syncRoles(User $user, array $roles): bool
    {
        return $user->syncRoles($roles);
    }
} 