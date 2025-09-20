<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LegalCase extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'provider_id',
        'case_number',
        'title',
        'description',
        'status',
        'priority',
        'progress',
        'contact_method',
        'contact_info',
        'service_fee',
        'payment_status',
        'attachments',
        'admin_notes',
        'provider_notes',
        'assigned_at',
        'completed_at'
    ];

    protected $casts = [
        'attachments' => 'array',
        'service_fee' => 'decimal:2',
        'assigned_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(CaseCategory::class, 'category_id');
    }

    public function provider()
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'legal_case_id');
    }
}
