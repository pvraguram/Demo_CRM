<?php

namespace Webkul\Attendance\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Webkul\Attendance\Models\Attendance;

class AttendanceReportExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected int $year, protected int $month)
    {
    }

    public function collection()
    {
        return Attendance::with('user')
            ->forMonth($this->year, $this->month)
            ->orderBy('date')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Employee',
            'Date',
            'Check-In',
            'Check-Out',
            'Status',
            'Late',
            'Approval Status',
        ];
    }

    public function map($attendance): array
    {
        return [
            $attendance->user->name ?? 'N/A',
            $attendance->date->format('d-m-Y'),
            $attendance->check_in_time ? $attendance->check_in_time->format('h:i A') : '-',
            $attendance->check_out_time ? $attendance->check_out_time->format('h:i A') : '-',
            ucfirst(str_replace('_', ' ', $attendance->status)),
            $attendance->is_late ? 'Yes' : 'No',
            ucfirst($attendance->approval_status),
        ];
    }
}
