<?php

namespace App\Policies;

use App\Models\LiveClass;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LiveClassPolicy
{
    public function view(User $user, LiveClass $liveClass): Response
    {
        return LiveClass::visibleTo($user)->whereKey($liveClass->id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Edit, start, complete, cancel, add a recording, see and correct attendance, join as host. */
    public function manage(User $user, LiveClass $liveClass): Response
    {
        if ($user->isStudent()) {
            // Outside the student's courses the class must look as if it did not exist.
            return $this->view($user, $liveClass)->allowed()
                ? Response::deny('Only staff can manage a live class.')
                : Response::denyAsNotFound();
        }

        return $this->view($user, $liveClass);
    }
}
