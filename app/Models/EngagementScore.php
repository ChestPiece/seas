<?php

namespace App\Models;

use App\Enums\Category;
use App\Enums\RiskLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EngagementScore extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['score' => 'float', 'category' => Category::class, 'risk_level' => RiskLevel::class, 'indicators' => 'array', 'calculated_at' => 'datetime'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }
}
