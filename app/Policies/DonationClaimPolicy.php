<?php

namespace App\Policies;

use App\Models\DonationClaim;
use App\Models\User;

class DonationClaimPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === 'relawan';
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, DonationClaim $donationClaim): bool
    {
        return $user->id === $donationClaim->user_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->role === 'relawan';
    }
}

