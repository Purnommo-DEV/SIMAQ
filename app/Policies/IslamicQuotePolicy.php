<?php

namespace App\Policies;

use App\Models\IslamicQuote;
use App\Models\User;

class IslamicQuotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('quote.view');
    }

    public function view(User $user, IslamicQuote $quote): bool
    {
        return $user->can('quote.view');
    }

    public function create(User $user): bool
    {
        return $user->can('quote.create');
    }

    public function update(User $user, IslamicQuote $quote): bool
    {
        return $user->can('quote.update');
    }

    public function delete(User $user, IslamicQuote $quote): bool
    {
        return $user->can('quote.delete');
    }

    public function updateDisplayMode(User $user): bool
    {
        return $user->can('quote.update');
    }
}
