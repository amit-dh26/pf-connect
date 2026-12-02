<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'designation', 'uan', 'joined_on', 'left_on', 'basic_wage', 'pf_member', 'profile', 'location_id'];

    protected $hidden = ['profile', 'photo_path', 'family_photo_path'];

    protected function casts(): array
    {
        return ['joined_on' => 'date', 'left_on' => 'date', 'basic_wage' => 'decimal:2', 'pf_member' => 'boolean', 'profile' => 'encrypted:array'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(MasterRecord::class, 'location_id');
    }

    public function monthlyInputs(): HasMany
    {
        return $this->hasMany(MonthlyInput::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
