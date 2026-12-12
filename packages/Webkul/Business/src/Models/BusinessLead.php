<?php

namespace Webkul\Business\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Business\Contracts\BusinessLead as BusinessLeadContract;

class BusinessLead extends Model implements BusinessLeadContract
{
    public const STAGES = ['new', 'contacted', 'won', 'lost'];

    protected $fillable = ['business_id', 'user_id', 'title', 'contact_name', 'contact_email', 'stage', 'notes'];
}
