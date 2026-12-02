<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class PfApproval extends Model
{
    use HasFactory;

    protected $fillable = ['revision', 'approved_by', 'note', 'snapshot'];

    protected function casts(): array
    {
        return ['snapshot' => 'array'];
    }

    public function exports(): HasMany
    {
        return $this->hasMany(EcrExport::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PfPeriod::class, 'pf_period_id');
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Approval snapshots cannot be overwritten. Reopen the period and create another revision.');
        });
        static::deleting(function (): void {
            throw new LogicException('Approval history must be retained.');
        });
    }
}
