<?php

namespace Webkul\MetaAds\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Webkul\Lead\Models\PipelineProxy;
use Webkul\Lead\Models\StageProxy;
use Webkul\Lead\Models\TypeProxy;
use Webkul\MetaAds\Contracts\MetaAdForm as MetaAdFormContract;
use Webkul\User\Models\GroupProxy;
use Webkul\User\Models\UserProxy;

class MetaAdForm extends Model implements MetaAdFormContract
{
    /**
     * Table name.
     *
     * @var string
     */
    protected $table = 'meta_ad_forms';

    /**
     * Mass assignable attributes.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'meta_ad_account_id',
        'meta_form_id',
        'name',
        'status',
        'questions',
        'field_mapping',
        'lead_pipeline_id',
        'lead_pipeline_stage_id',
        'lead_type_id',
        'routing_group_id',
        'eligible_user_ids',
        'last_assigned_user_id',
        'assignment_start_time',
        'assignment_end_time',
        'last_synced_at',
        'is_active',
    ];

    /**
     * Attribute casts.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'questions' => 'array',
        'field_mapping' => 'array',
        'eligible_user_ids' => 'array',
        'last_synced_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Parent Meta account/page.
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(MetaAdAccountProxy::modelClass(), 'meta_ad_account_id');
    }

    /**
     * Target CRM lead pipeline.
     */
    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(PipelineProxy::modelClass(), 'lead_pipeline_id');
    }

    /**
     * Target CRM pipeline stage.
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(StageProxy::modelClass(), 'lead_pipeline_stage_id');
    }

    /**
     * Target CRM lead type.
     */
    public function leadType(): BelongsTo
    {
        return $this->belongsTo(TypeProxy::modelClass(), 'lead_type_id');
    }

    /**
     * Sales group used for round-robin rep selection.
     */
    public function routingGroup(): BelongsTo
    {
        return $this->belongsTo(GroupProxy::modelClass(), 'routing_group_id');
    }

    /**
     * Last assigned user cursor for round-robin rotation.
     */
    public function lastAssignedUser(): BelongsTo
    {
        return $this->belongsTo(UserProxy::modelClass(), 'last_assigned_user_id');
    }

    /**
     * Captured Meta leads belonging to this form.
     */
    public function adLeads(): HasMany
    {
        return $this->hasMany(MetaAdLeadProxy::modelClass(), 'meta_ad_form_id');
    }
}
