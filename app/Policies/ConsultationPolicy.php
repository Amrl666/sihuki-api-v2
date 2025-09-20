<?php

namespace App\Policies;

use App\Models\Consultation;
use App\Models\User;

class ConsultationPolicy
{
    public function view(User $user, Consultation $consultation): bool
    {
        return $consultation->user_id === $user->id || optional($user->provider)->id === $consultation->provider_id;
    }

    public function update(User $user, Consultation $consultation): bool
    {
        return $this->view($user, $consultation);
    }
}






