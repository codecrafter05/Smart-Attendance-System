<?php

namespace App\Filament\Resources\AttendanceResource\Pages;

use App\Filament\Resources\AttendanceResource;
use App\Exports\AttendanceExport;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\URL;

class ListAttendances extends ListRecords
{
    protected static string $resource = AttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
            Actions\Action::make('export')
                ->label('Export to Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->form([
                    \Filament\Forms\Components\Select::make('employee_id')
                        ->label('Employee')
                        ->options(\App\Models\Employee::where('is_active', true)->pluck('name', 'id'))
                        ->searchable()
                        ->preload(),
                    \Filament\Forms\Components\DatePicker::make('date_from')
                        ->label('From Date'),
                    \Filament\Forms\Components\DatePicker::make('date_to')
                        ->label('To Date'),
                ])
                ->action(function (array $data) {
                    $employee = null;
                    if ($data['employee_id']) {
                        $employee = \App\Models\Employee::find($data['employee_id']);
                    }
                    
                    $fileName = $employee 
                        ? $employee->name . '_' . now()->format('Y-m-d') . '.xlsx'
                        : 'attendance_' . now()->format('Y-m-d_His') . '.xlsx';
                    
                    // Clean filename (remove special characters)
                    $fileName = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $fileName);
                    
                    return Excel::download(
                        new AttendanceExport(
                            $data['employee_id'] ?? null,
                            $data['date_from'] ?? null,
                            $data['date_to'] ?? null
                        ),
                        $fileName
                    );
                })
                ->requiresConfirmation(false),
        ];
    }
}
