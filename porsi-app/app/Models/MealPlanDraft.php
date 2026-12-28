<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MealPlanDraft extends Model
{
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_PLANNING = 'planning';
    public const STATUS_AWAITING_APPROVAL = 'awaiting_approval';
    public const STATUS_REVISION_REQUESTED = 'revision_requested';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_FAILED = 'failed';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_COMMITTED = 'committed';

    protected $fillable = [
        'user_id',
        'agent_run_id',
        'parent_draft_id',
        'version',
        'status',
        'request_json',
        'summary_json',
        'grocery_breakdown_json',
        'estimated_total',
        'budget_amount',
        'price_data_status',
        'warnings_json',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'request_json' => 'array',
            'summary_json' => 'array',
            'grocery_breakdown_json' => 'array',
            'estimated_total' => 'integer',
            'budget_amount' => 'integer',
            'warnings_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agentRun(): BelongsTo
    {
        return $this->belongsTo(AgentRun::class);
    }

    public function parentDraft(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_draft_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MealPlanDraftItem::class, 'draft_id')->orderBy('day_number');
    }

    public function mealPlan(): HasOne
    {
        return $this->hasOne(MealPlan::class, 'source_draft_id');
    }
}
