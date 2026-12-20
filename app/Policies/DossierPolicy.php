<?php

namespace App\Policies;

use App\Models\Dossier;
use App\Models\User;

class DossierPolicy
{
    private function staff(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(['notaire', 'secretaire']);
    }

    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, Dossier $dossier): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, Dossier $dossier): bool
    {
        return $this->staff($user) && in_array($dossier->statut, ['ouvert', 'en_cours']);
    }

    public function archive(User $user, Dossier $dossier): bool
    {
        return $user->is_active && $user->hasRole('notaire') && $dossier->statut === 'signe';
    }

    public function delete(User $user, Dossier $dossier): bool
    {
        return $this->staff($user) && $dossier->statut === 'ouvert';
    }
}
