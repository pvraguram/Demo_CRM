<?php

namespace Webkul\Attendance\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class CompanyHoliday extends Model
{
    protected $table = 'company_holidays';

    protected $fillable = [
        'date',
        'title',
        'is_recurring_yearly',
    ];

    protected $casts = [
        'date'                => 'date',
        'is_recurring_yearly' => 'boolean',
    ];

    /**
     * Returns true if the given date is a one-off holiday, or matches a
     * recurring-yearly holiday's month/day (e.g. a fixed-date festival).
     */
    public static function isHoliday($date): bool
    {
        $date = Carbon::parse($date);

        return static::where(function ($query) use ($date) {
            $query->whereDate('date', $date->toDateString())
                ->orWhere(function ($q) use ($date) {
                    $q->where('is_recurring_yearly', true)
                        ->whereMonth('date', $date->month)
                        ->whereDay('date', $date->day);
                });
        })->exists();
    }
}
