<?php

namespace App\Policies;

use App\Models\Enrolment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EnrolmentPolicy
{
    public function view(User $user, Enrolment $enrolment): Response
    {
        return Enrolment::visibleTo($user)->whereKey($enrolment->id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function administer(User $user, ?Enrolment $enrolment = null): bool
    {
        return $user->isAdmin();
    }
}
