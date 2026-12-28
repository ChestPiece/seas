<?php

namespace App\Models;

use App\Enums\RiskLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recommendation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_read' => 'boolean', 'priority' => RiskLevel::class];
    }

    public function engagementScore(): BelongsTo
    {
        return $this->belongsTo(EngagementScore::class);
    }
}
