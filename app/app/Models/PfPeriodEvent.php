<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class PfPeriodEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['pf_approval_id', 'user_id', 'action', 'reason', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Period events cannot be overwritten.');
        });
        static::deleting(function (): void {
            throw new LogicException('Period events must be retained.');
        });
    }
}
