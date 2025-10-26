<?php

namespace App\Traits;

trait HasAdminRole
{
    /**
     * Check if the user is an admin.
     *
     * @return bool
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Make the user an admin.
     *
     * @return bool
     */
    public function makeAdmin(): bool
    {
        return $this->update(['role' => 'admin']);
    }

    /**
     * Remove admin role from the user.
     *
     * @return bool
     */
    public function removeAdmin(): bool
    {
        return $this->update(['role' => 'user']);
    }
} 