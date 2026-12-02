<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class EcrExportEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'action', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Export events cannot be overwritten.');
        });
        static::deleting(function (): void {
            throw new LogicException('Export events must be retained.');
        });
    }
}
