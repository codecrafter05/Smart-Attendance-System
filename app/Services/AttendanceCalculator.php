<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Attendance;
use App\Models\HikLog;
use Carbon\Carbon;

class AttendanceCalculator
{
    // Official work window: 8:00 AM - 4:00 PM
    private const OFFICIAL_START_TIME = '08:00';
    private const OFFICIAL_END_TIME = '16:00';
    private const REQUIRED_WORKING_HOURS = 7; // 7 hours in minutes = 420
    private const REQUIRED_WORKING_MINUTES = 420;
    private const LATE_THRESHOLD_TIME = '09:00'; // After 9:00 AM is considered late

    /**
     * Process attendance for a specific employee on a specific date
     */
    public function processEmployeeAttendance(Employee $employee, Carbon $date): Attendance
    {
        // Normalize person_id for comparison (remove leading zeros)
        $employeePersonId = trim($employee->hikvision_person_id);
        $normalizedEmployeeId = ltrim($employeePersonId, '0');
        if (empty($normalizedEmployeeId)) {
            $normalizedEmployeeId = '0';
        }
        
        // Get all logs for this employee on this date
        // Match both with and without leading zeros (e.g., "00000017" matches "17" and "00000017")
        $logs = HikLog::whereDate('authentication_date', $date->format('Y-m-d'))
            ->where(function($query) use ($employeePersonId, $normalizedEmployeeId) {
                // Exact match
                $query->where('person_id', $employeePersonId)
                      // Match without leading zeros
                      ->orWhere('person_id', $normalizedEmployeeId)
                      // Match with leading zeros (8 digits)
                      ->orWhere('person_id', str_pad($normalizedEmployeeId, 8, '0', STR_PAD_LEFT))
                      // Match with leading zeros (9 digits)
                      ->orWhere('person_id', str_pad($normalizedEmployeeId, 9, '0', STR_PAD_LEFT));
            })
            ->orderBy('authentication_datetime')
            ->get();

        if ($logs->isEmpty()) {
            // No logs = Absent
            return $this->createAbsentAttendance($employee, $date);
        }

        // First event = Check-in, Last event = Check-out
        $checkIn = $logs->first()->authentication_datetime;
        $checkOut = $logs->last()->authentication_datetime;

        // Calculate working hours in minutes
        $workingMinutes = $checkIn->diffInMinutes($checkOut);

        // Calculate expected checkout time based on flexible rules
        $expectedCheckout = $this->calculateExpectedCheckout($checkIn);

        // Calculate late minutes (if arrived after 9:00 AM)
        $lateMinutes = $this->calculateLateMinutes($checkIn);

        // Calculate early leave minutes (if left before completing 7 hours)
        $earlyLeaveMinutes = $this->calculateEarlyLeaveMinutes($checkIn, $checkOut);

        // Determine status
        $status = $this->determineStatus($lateMinutes, $earlyLeaveMinutes, $checkOut, $expectedCheckout);

        // Create or update attendance record
        return Attendance::updateOrCreate(
            [
                'employee_id' => $employee->id,
                'date' => $date->format('Y-m-d'),
            ],
            [
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'working_hours_minutes' => $workingMinutes,
                'late_minutes' => $lateMinutes,
                'early_leave_minutes' => $earlyLeaveMinutes,
                'status' => $status,
            ]
        );
    }

    /**
     * Calculate expected checkout time based on flexible rules
     * Rule: Employee must complete 7 hours from check-in time
     */
    private function calculateExpectedCheckout(Carbon $checkIn): Carbon
    {
        $expectedCheckout = $checkIn->copy()->addHours(self::REQUIRED_WORKING_HOURS);

        // If expected checkout is after official end time (4:00 PM), cap it at 4:00 PM
        $officialEndTime = Carbon::parse($checkIn->format('Y-m-d') . ' ' . self::OFFICIAL_END_TIME);
        
        if ($expectedCheckout->gt($officialEndTime)) {
            return $officialEndTime;
        }

        return $expectedCheckout;
    }

    /**
     * Calculate late minutes if employee arrived after 9:00 AM
     */
    private function calculateLateMinutes(Carbon $checkIn): int
    {
        $lateThreshold = Carbon::parse($checkIn->format('Y-m-d') . ' ' . self::LATE_THRESHOLD_TIME);

        if ($checkIn->gt($lateThreshold)) {
            return $checkIn->diffInMinutes($lateThreshold);
        }

        return 0;
    }

    /**
     * Calculate early leave minutes if employee left before completing 7 hours
     */
    private function calculateEarlyLeaveMinutes(Carbon $checkIn, Carbon $checkOut): int
    {
        $expectedCheckout = $this->calculateExpectedCheckout($checkIn);

        if ($checkOut->lt($expectedCheckout)) {
            return $checkOut->diffInMinutes($expectedCheckout);
        }

        return 0;
    }

    /**
     * Determine attendance status based on calculations
     */
    private function determineStatus(int $lateMinutes, int $earlyLeaveMinutes, Carbon $checkOut, Carbon $expectedCheckout): string
    {
        if ($lateMinutes > 0 && $earlyLeaveMinutes > 0) {
            return 'late'; // Late arrival takes priority
        }

        if ($lateMinutes > 0) {
            return 'late';
        }

        if ($earlyLeaveMinutes > 0) {
            return 'early_leave';
        }

        // Check if missing checkout (no checkout recorded but should have one)
        if ($checkOut->eq($checkOut->copy()->startOfDay())) {
            return 'missing_checkout';
        }

        return 'present';
    }

    /**
     * Create absent attendance record
     */
    private function createAbsentAttendance(Employee $employee, Carbon $date): Attendance
    {
        return Attendance::updateOrCreate(
            [
                'employee_id' => $employee->id,
                'date' => $date->format('Y-m-d'),
            ],
            [
                'check_in' => null,
                'check_out' => null,
                'working_hours_minutes' => 0,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'status' => 'absent',
            ]
        );
    }

    /**
     * Process attendance for all employees on a specific date
     */
    public function processAllEmployeesAttendance(Carbon $date): void
    {
        $employees = Employee::where('is_active', true)->get();

        foreach ($employees as $employee) {
            $this->processEmployeeAttendance($employee, $date);
        }
    }

    /**
     * Process attendance for yesterday (for daily scheduled job)
     */
    public function processYesterdayAttendance(): void
    {
        $yesterday = Carbon::yesterday();
        $this->processAllEmployeesAttendance($yesterday);
    }
}
