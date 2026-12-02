<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyInput extends Model
{
    use HasFactory;

    protected $fillable = ['month', 'paid_days', 'ncp_days', 'earned_basic', 'earned_da', 'earned_other', 'remarks', 'updated_by', 'ecr_gross_wages', 'ecr_refund_advances'];

    protected function casts(): array
    {
        return ['month' => 'date', 'paid_days' => 'decimal:2', 'ncp_days' => 'integer', 'earned_basic' => 'decimal:2', 'earned_da' => 'decimal:2', 'earned_other' => 'decimal:2', 'ecr_gross_wages' => 'decimal:2', 'ecr_refund_advances' => 'decimal:2'];
    }

    public function pfCalculations(): HasMany
    {
        return $this->hasMany(PfCalculation::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function getEnteredEarningsAttribute(): string
    {
        return bcadd(bcadd($this->earned_basic, $this->earned_da, 2), $this->earned_other, 2);
    }
}
