<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Company extends Model
{
    use HasFactory;

    protected $attributes = ['is_demo' => false];

    protected function casts(): array
    {
        return ['is_demo' => 'boolean', 'profile' => 'array'];
    }

    protected $fillable = ['code', 'name', 'pf_code', 'city', 'address', 'profile', 'state_id'];

    public function masterRecords(): HasMany
    {
        return $this->hasMany(MasterRecord::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(MasterRecord::class, 'state_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pfPeriods(): HasMany
    {
        return $this->hasMany(PfPeriod::class);
    }

    public function approvals(): HasManyThrough
    {
        return $this->hasManyThrough(PfApproval::class, PfPeriod::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
