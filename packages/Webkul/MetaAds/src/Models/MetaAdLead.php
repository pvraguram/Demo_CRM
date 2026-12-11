<?php

namespace Webkul\MetaAds\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Contact\Models\PersonProxy;
use Webkul\Lead\Models\LeadProxy;
use Webkul\MetaAds\Contracts\MetaAdLead as MetaAdLeadContract;
use Webkul\User\Models\UserProxy;

class MetaAdLead extends Model implements MetaAdLeadContract
{
    /**
     * Table name.
     *
     * @var string
     */
    protected $table = 'meta_ad_leads';

    /**
     * Mass assignable attributes.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'meta_ad_account_id',
        'meta_ad_form_id',
        'meta_leadgen_id',
        'meta_form_raw_id',
        'meta_ad_id',
        'meta_adset_id',
        'meta_campaign_id',
        'lead_id',
        'person_id',
        'assigned_user_id',
        'raw_payload',
        'status',
        'assignment_status',
        'error_message',
        'meta_created_at',
        'synced_at',
        'queued_at',
        'assigned_at',
    ];

    /**
     * Attribute casts.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'raw_payload' => 'array',
        'meta_created_at' => 'datetime',
        'synced_at' => 'datetime',
        'queued_at' => 'datetime',
        'assigned_at' => 'datetime',
    ];

    /**
     * Associated Meta account/page.
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(MetaAdAccountProxy::modelClass(), 'meta_ad_account_id');
    }

    /**
     * Associated Meta form.
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(MetaAdFormProxy::modelClass(), 'meta_ad_form_id');
    }

    /**
     * Linked CRM lead.
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(LeadProxy::modelClass(), 'lead_id');
    }

    /**
     * Linked CRM contact person.
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(PersonProxy::modelClass(), 'person_id');
    }

    /**
     * Assigned CRM sales rep.
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(UserProxy::modelClass(), 'assigned_user_id');
    }
}
