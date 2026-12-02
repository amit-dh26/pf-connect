<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PfPeriod extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'month', 'current_approval_id'];

    protected function casts(): array
    {
        return ['month' => 'date', 'current_approval_id' => 'integer'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(PfApproval::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(PfPeriodEvent::class);
    }

    public function currentApproval(): BelongsTo
    {
        return $this->belongsTo(PfApproval::class, 'current_approval_id');
    }
}
