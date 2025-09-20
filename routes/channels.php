<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('consultations.{consultationId}', function ($user, $consultationId) {
    // Allow user who owns the consultation or the provider assigned to it
    $consultation = \App\Models\Consultation::find($consultationId);
    if (!$consultation) return false;
    return $consultation->user_id === $user->id || optional($user->provider)->id === $consultation->provider_id;
});






