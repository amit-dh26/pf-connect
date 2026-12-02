<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class EcrExport extends Model
{
    use HasFactory;

    protected $fillable = ['created_by', 'spec_version', 'mode', 'filename', 'checksum', 'member_count', 'totals', 'contents'];

    protected $hidden = ['contents'];

    protected function casts(): array
    {
        return ['contents' => 'encrypted', 'totals' => 'array'];
    }

    public function approval(): BelongsTo
    {
        return $this->belongsTo(PfApproval::class, 'pf_approval_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(EcrExportEvent::class);
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Generated ECR files are immutable.');
        });
        static::deleting(function (): void {
            throw new LogicException('Generated ECR history must be retained.');
        });
    }
}
