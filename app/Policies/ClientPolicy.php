<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    private function staff(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(['notaire', 'secretaire']);
    }

    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, Client $client): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, Client $client): bool
    {
        return $this->staff($user);
    }

    public function delete(User $user, Client $client): bool
    {
        return $this->staff($user);
    }
}
