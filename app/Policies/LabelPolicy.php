<?php

namespace App\Policies;

use App\Models\Label;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LabelPolicy
{
    /**
     * A user can only view a label that belongs to them.
     * Otherwise we answer 404 so the label's existence is not revealed.
     */
    public function view(User $user, Label $label): Response
    {
        return $user->id === $label->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
