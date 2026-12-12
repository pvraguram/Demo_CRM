<?php

namespace Webkul\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Webkul\Business\Contracts\Business as BusinessContract;
use Webkul\User\Models\UserProxy;

class Business extends Model implements BusinessContract
{
    protected $fillable = ['name', 'archived_at'];

    protected $casts = ['archived_at' => 'datetime'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(UserProxy::modelClass(), 'business_users');
    }
}
