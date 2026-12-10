<?php

namespace Webkul\Attendance\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\User\Models\User;

class Attendance extends Model
{
    protected $table = 'attendances';

    protected $fillable = [
        'user_id',
        'date',
        'check_in_time',
        'check_out_time',
        'status',
        'is_late',
        'approval_status',
        'approved_by',
        'approval_reason',
    ];

    protected $casts = [
        'date'           => 'date',
        'check_in_time'  => 'datetime',
        'check_out_time' => 'datetime',
        'is_late'        => 'boolean',
    ];

    /**
     * The employee this attendance record belongs to.
     * NOTE: adjust the User model's namespace below if your Krayin
     * version uses a different path (check packages/Webkul/User/src/Models/User.php).
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The admin who approved/rejected/overrode this record.
     */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending($query)
    {
        return $query->where('approval_status', 'pending');
    }

    public function scopeForMonth($query, $year, $month)
    {
        return $query->whereYear('date', $year)->whereMonth('date', $month);
    }
}
