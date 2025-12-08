<?php

namespace App\Exports;

use App\Models\Attendance;
use App\Models\Employee;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AttendanceExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithCustomStartCell
{
    protected $employeeId;
    protected $dateFrom;
    protected $dateTo;
    protected $employee;
    protected $allDates;

    public function __construct($employeeId = null, $dateFrom = null, $dateTo = null)
    {
        $this->employeeId = $employeeId;
        $this->dateFrom = $dateFrom ? Carbon::parse($dateFrom) : null;
        $this->dateTo = $dateTo ? Carbon::parse($dateTo) : null;
        
        if ($this->employeeId) {
            $this->employee = Employee::find($this->employeeId);
        }
        
        // Generate all dates between dateFrom and dateTo
        if ($this->dateFrom && $this->dateTo) {
            $this->allDates = [];
            $current = $this->dateFrom->copy();
            while ($current->lte($this->dateTo)) {
                $this->allDates[] = $current->copy();
                $current->addDay();
            }
        }
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        // Get existing attendance records
        $query = Attendance::with('employee')
            ->orderBy('date', 'asc');

        if ($this->employeeId) {
            $query->where('employee_id', $this->employeeId);
        }

        if ($this->dateFrom) {
            $query->whereDate('date', '>=', $this->dateFrom);
        }

        if ($this->dateTo) {
            $query->whereDate('date', '<=', $this->dateTo);
        }

        $attendances = $query->get()->keyBy(function ($item) {
            return $item->date->format('Y-m-d');
        });

        // Create collection with all dates (including missing ones)
        $collection = collect();
        
        if ($this->allDates) {
            foreach ($this->allDates as $date) {
                $dateKey = $date->format('Y-m-d');
                if (isset($attendances[$dateKey])) {
                    $collection->push($attendances[$dateKey]);
                } else {
                    // Create empty attendance record for missing dates
                    $emptyAttendance = new Attendance();
                    $emptyAttendance->date = $date;
                    $emptyAttendance->check_in = null;
                    $emptyAttendance->check_out = null;
                    $emptyAttendance->status = 'absent';
                    $emptyAttendance->notes = null;
                    if ($this->employee) {
                        $emptyAttendance->setRelation('employee', $this->employee);
                    }
                    $collection->push($emptyAttendance);
                }
            }
        } else {
            return $attendances->values();
        }

        return $collection;
    }
    
    /**
     * @return string
     */
    public function startCell(): string
    {
        return 'A4'; // Start after header rows
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'Month',
            'Time In',
            'Time Out',
            'Comments',
        ];
    }

    /**
     * @param Attendance $attendance
     * @return array
     */
    public function map($attendance): array
    {
        $date = $attendance->date ? $attendance->date->format('d-M-y') : '';
        
        // Only show time if check_in exists
        $timeIn = '';
        $timeOut = '';
        if ($attendance->check_in) {
            $timeIn = $attendance->check_in->format('g:i a');
        }
        if ($attendance->check_out && $attendance->check_out->ne($attendance->check_in)) {
            $timeOut = $attendance->check_out->format('g:i a');
        }
        
        $comments = '';
        if ($attendance->status === 'late') {
            $comments = 'Late';
        } elseif ($attendance->status === 'early_leave') {
            $comments = 'Left Early';
        } elseif ($attendance->notes) {
            // If there are notes (like "Sport Leave", "AI Sessions"), use them
            $comments = $attendance->notes;
        }
        // If absent and no notes, leave comments empty for HR to fill

        return [
            $date,
            $timeIn,
            $timeOut,
            $comments,
        ];
    }

    /**
     * @param Worksheet $sheet
     * @return void
     */
    public function styles(Worksheet $sheet)
    {
        // Add header information
        if ($this->employee) {
            $sheet->setCellValue('A1', 'Employee\'s name:');
            $sheet->setCellValue('B1', $this->employee->name);
            
            if ($this->dateFrom) {
                $monthYear = $this->dateFrom->format('M Y');
                $sheet->setCellValue('A2', 'Month:');
                $sheet->setCellValue('B2', $monthYear);
            }
        }
        
        // Style header row (table headers)
        $headerRow = 4;
        $sheet->getStyle('A' . $headerRow . ':D' . $headerRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E0E0E0'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);

        // Style data rows
        $highestRow = $sheet->getHighestRow();
        $dataStartRow = $headerRow + 1;
        
        for ($row = $dataStartRow; $row <= $highestRow; $row++) {
            $commentsCell = $sheet->getCell('D' . $row)->getValue();
            $timeInCell = $sheet->getCell('B' . $row)->getValue();
            
            // Apply borders to all cells
            $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ]);
            
            if ($commentsCell === 'Late') {
                // Red background for Late
                $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FF6B6B'],
                    ],
                ]);
            } elseif ($commentsCell === 'Left Early') {
                // Yellow background for Left Early
                $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FFE66D'],
                    ],
                ]);
            } elseif (!empty($commentsCell) && $commentsCell !== 'Absent' && $timeInCell === '') {
                // Blue background for Excused (when there's a comment but no time in)
                $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '4A90E2'],
                    ],
                ]);
            } else {
                // White background for normal rows
                $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FFFFFF'],
                    ],
                ]);
            }
        }
        
        // Add legend at the bottom
        $legendRow = $highestRow + 3;
        $sheet->setCellValue('A' . $legendRow, 'Late');
        $sheet->getStyle('A' . $legendRow)->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FF6B6B'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);
        
        $sheet->setCellValue('B' . $legendRow, 'Left Early');
        $sheet->getStyle('B' . $legendRow)->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFE66D'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);
        
        $sheet->setCellValue('C' . $legendRow, 'Excused');
        $sheet->getStyle('C' . $legendRow)->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4A90E2'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);
    }

    /**
     * @return array
     */
    public function columnWidths(): array
    {
        return [
            'A' => 15,
            'B' => 15,
            'C' => 15,
            'D' => 30,
        ];
    }
}
