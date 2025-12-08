<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Employee;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class GenerateMonthlyReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:generate-monthly-report {--month=} {--year=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate monthly attendance report and email it to HR';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $month = $this->option('month') ?: Carbon::now()->subMonth()->month;
        $year = $this->option('year') ?: Carbon::now()->subMonth()->year;

        $this->info("Generating monthly report for {$year}-{$month}");

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth();

        $employees = Employee::where('is_active', true)->get();
        $reportData = [];

        foreach ($employees as $employee) {
            $attendances = Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', [$startDate, $endDate])
                ->get();

            $totalWorkingHours = $attendances->sum('working_hours_minutes') / 60;
            $totalLateMinutes = $attendances->sum('late_minutes');
            $totalEarlyLeaveMinutes = $attendances->sum('early_leave_minutes');
            $presentDays = $attendances->where('status', 'present')->count();
            $lateDays = $attendances->where('status', 'late')->count();
            $earlyLeaveDays = $attendances->where('status', 'early_leave')->count();
            $absentDays = $attendances->where('status', 'absent')->count();

            $reportData[] = [
                'employee' => $employee->name,
                'employee_code' => $employee->employee_code,
                'total_working_hours' => round($totalWorkingHours, 2),
                'present_days' => $presentDays,
                'late_days' => $lateDays,
                'early_leave_days' => $earlyLeaveDays,
                'absent_days' => $absentDays,
                'total_late_minutes' => $totalLateMinutes,
                'total_early_leave_minutes' => $totalEarlyLeaveMinutes,
                'attendances' => $attendances,
            ];
        }

        // TODO: Generate PDF/Excel and send email
        // For now, just output to console
        $this->table(
            ['Employee', 'Code', 'Working Hours', 'Present', 'Late', 'Early Leave', 'Absent'],
            collect($reportData)->map(function ($data) {
                return [
                    $data['employee'],
                    $data['employee_code'] ?? 'N/A',
                    $data['total_working_hours'],
                    $data['present_days'],
                    $data['late_days'],
                    $data['early_leave_days'],
                    $data['absent_days'],
                ];
            })->toArray()
        );

        $this->info('Monthly report generated successfully!');
        $this->info('TODO: Implement PDF/Excel generation and email sending');
    }
}
