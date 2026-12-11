<?php

namespace Webkul\MetaAds\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Webkul\MetaAds\Contracts\MetaAdAccount as MetaAdAccountContract;
use Webkul\User\Models\UserProxy;

class MetaAdAccount extends Model implements MetaAdAccountContract
{
    /**
     * Table name.
     *
     * @var string
     */
    protected $table = 'meta_ad_accounts';

    /**
     * Mass assignable attributes.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'page_id',
        'page_name',
        'app_id',
        'app_secret',
        'access_token',
        'verify_token',
        'is_active',
        'last_verified_at',
        'subscribed_at',
        'user_id',
    ];

    /**
     * Attribute casts.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'app_secret' => 'encrypted',
        'access_token' => 'encrypted',
        'is_active' => 'boolean',
        'last_verified_at' => 'datetime',
        'subscribed_at' => 'datetime',
    ];

    /**
     * Hidden attributes for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'app_secret',
        'access_token',
        'verify_token',
    ];

    /**
     * Get the CRM user who configured this Meta Page connection.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(UserProxy::modelClass());
    }

    /**
     * Get the lead forms imported for this Meta Page.
     */
    public function forms(): HasMany
    {
        return $this->hasMany(MetaAdFormProxy::modelClass(), 'meta_ad_account_id');
    }

    /**
     * Get captured lead logs for this Meta Page.
     */
    public function leads(): HasMany
    {
        return $this->hasMany(MetaAdLeadProxy::modelClass(), 'meta_ad_account_id');
    }
}
