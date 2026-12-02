<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterRecord extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'state_id', 'address', 'postal_code', 'ifsc', 'branch', 'starts_at', 'ends_at', 'minimum_wage', 'maximum_wage', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'minimum_wage' => 'decimal:2', 'maximum_wage' => 'decimal:2'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(self::class, 'state_id');
    }
}
