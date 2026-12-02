<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class PfCalculation extends Model
{
    use HasFactory;

    protected $fillable = ['created_by', 'rule_version', 'source_hash', 'source_snapshot', 'review', 'result'];

    protected function casts(): array
    {
        return ['source_snapshot' => 'array', 'review' => 'array', 'result' => 'array'];
    }

    public function monthlyInput(): BelongsTo
    {
        return $this->belongsTo(MonthlyInput::class);
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('PF snapshots are immutable. Create a new calculation.');
        });
        static::deleting(function (): void {
            throw new LogicException('PF snapshots must be retained.');
        });
    }
}
