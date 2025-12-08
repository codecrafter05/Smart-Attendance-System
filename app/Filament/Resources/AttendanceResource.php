<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceResource\Pages;
use App\Filament\Resources\AttendanceResource\RelationManagers;
use App\Models\Attendance;
use App\Models\Employee;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Carbon\Carbon;

class AttendanceResource extends Resource
{
    protected static ?string $model = Attendance::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Attendance';

    protected static ?string $modelLabel = 'Attendance Record';

    protected static ?string $pluralModelLabel = 'Attendance Records';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('employee_id')
                    ->label('Employee')
                    ->relationship('employee', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Forms\Components\DatePicker::make('date')
                    ->label('Date')
                    ->required()
                    ->default(now())
                    ->displayFormat('Y-m-d'),
                Forms\Components\DateTimePicker::make('check_in')
                    ->label('Check In Time')
                    ->displayFormat('Y-m-d H:i:s'),
                Forms\Components\DateTimePicker::make('check_out')
                    ->label('Check Out Time')
                    ->displayFormat('Y-m-d H:i:s'),
                Forms\Components\TextInput::make('working_hours_minutes')
                    ->label('Working Hours (Minutes)')
                    ->numeric()
                    ->default(0),
                Forms\Components\TextInput::make('late_minutes')
                    ->label('Late Minutes')
                    ->numeric()
                    ->default(0),
                Forms\Components\TextInput::make('early_leave_minutes')
                    ->label('Early Leave Minutes')
                    ->numeric()
                    ->default(0),
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options([
                        'present' => 'Present',
                        'late' => 'Late',
                        'early_leave' => 'Early Leave',
                        'missing_checkout' => 'Missing Checkout',
                        'absent' => 'Absent',
                    ])
                    ->default('present'),
                Forms\Components\Textarea::make('notes')
                    ->label('Notes')
                    ->rows(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.name')
                    ->label('Employee')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('date')
                    ->label('Date')
                    ->date('Y-m-d')
                    ->sortable(),
                Tables\Columns\TextColumn::make('check_in')
                    ->label('Check In')
                    ->dateTime('H:i:s')
                    ->sortable(),
                Tables\Columns\TextColumn::make('check_out')
                    ->label('Check Out')
                    ->dateTime('H:i:s')
                    ->sortable(),
                Tables\Columns\TextColumn::make('working_hours')
                    ->label('Working Hours')
                    ->formatStateUsing(fn ($record) => number_format($record->working_hours, 2) . ' hours')
                    ->sortable(),
                Tables\Columns\TextColumn::make('late_minutes')
                    ->label('Late (Minutes)')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('early_leave_minutes')
                    ->label('Early Leave (Minutes)')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'present' => 'success',
                        'late' => 'warning',
                        'early_leave' => 'danger',
                        'missing_checkout' => 'info',
                        'absent' => 'secondary',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'present' => 'Present',
                        'late' => 'Late',
                        'early_leave' => 'Early Leave',
                        'missing_checkout' => 'Missing Checkout',
                        'absent' => 'Absent',
                        default => $state,
                    })
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('employee_id')
                    ->label('Employee')
                    ->relationship('employee', 'name')
                    ->searchable()
                    ->preload(),
                Filter::make('date')
                    ->form([
                        Forms\Components\DatePicker::make('date_from')
                            ->label('From Date'),
                        Forms\Components\DatePicker::make('date_to')
                            ->label('To Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '>=', $date),
                            )
                            ->when(
                                $data['date_to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '<=', $date),
                            );
                    }),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'present' => 'Present',
                        'late' => 'Late',
                        'early_leave' => 'Early Leave',
                        'missing_checkout' => 'Missing Checkout',
                        'absent' => 'Absent',
                    ]),
                Filter::make('month')
                    ->form([
                        Forms\Components\Select::make('month')
                            ->label('Month')
                            ->options([
                                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
                            ])
                            ->default(now()->month),
                        Forms\Components\Select::make('year')
                            ->label('Year')
                            ->options(collect(range(now()->year - 2, now()->year + 1))->mapWithKeys(fn ($year) => [$year => $year]))
                            ->default(now()->year),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['month'] && $data['year'],
                                fn (Builder $query): Builder => $query->whereYear('date', $data['year'])
                                    ->whereMonth('date', $data['month']),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->headerActions([
                // Export will be added later with filament-export package
            ])
            ->defaultSort('date', 'desc')
            ->poll('30s');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAttendances::route('/'),
            'create' => Pages\CreateAttendance::route('/create'),
            'edit' => Pages\EditAttendance::route('/{record}/edit'),
        ];
    }
}
