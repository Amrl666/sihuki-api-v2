<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'consultation_id', 'legal_case_id', 'payment_method', 'amount', 'currency', 'status', 'gateway_ref', 'type', 'meta'
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function consultation()
    {
        return $this->belongsTo(Consultation::class);
    }

    public function legalCase()
    {
        return $this->belongsTo(LegalCase::class, 'legal_case_id');
    }
}
