<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venue;

/** Venues are managed by staff who create tournaments. */
class VenuePolicy
{
    private function manages(User $user): bool
    {
        return $user->can('tournaments.create') || $user->can('tournaments.manage_all') || $user->can('catalog.manage');
    }

    public function viewAny(User $user): bool
    {
        return $this->manages($user);
    }

    public function view(User $user, Venue $venue): bool
    {
        return $this->manages($user);
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    public function update(User $user, Venue $venue): bool
    {
        return $this->manages($user);
    }

    public function delete(User $user, Venue $venue): bool
    {
        return $this->manages($user) && ! $venue->tournaments()->exists();
    }
}
