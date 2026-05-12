<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HrdApprovalResource\Pages;
use App\Filament\Resources\RequestResource;
use App\Models\Request;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Enums\ActionsPosition;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\ViewAction;

class HrdApprovalResource extends Resource
{
    protected static ?string $model = Request::class;

    protected static ?string $navigationIcon = 'heroicon-o-check-badge';
    protected static ?string $pluralModelLabel = 'Form manager';
    protected static ?string $navigationLabel = 'Form manager';
    protected static ?string $navigationGroup = 'Pengajuan';
    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();
        // Role 1 = CEO
        return $user && $user->id_roles === 1;
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        return RequestResource::form($form);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employes.user.name')
                    ->label('Karyawan')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => $record->employes?->position ?? '-')
                    ->icon('heroicon-o-user'),

                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'izin' => 'warning',
                        'lembur' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'izin' => '✈️ Izin',
                        'lembur' => '⏰ Lembur',
                        default => $state,
                    }),

                TextColumn::make('details')
                    ->label('Detail')
                    ->state(function ($record): string {
                        if ($record->type === 'izin') {
                            return $record->leave_type
                                ? str_replace('_', ' ', ucfirst($record->leave_type))
                                : '-';
                        }
                        if ($record->type === 'lembur') {
                            return 'Kerja Lembur';
                        }
                        return '-';
                    })
                    ->description(fn ($record) => \Illuminate\Support\Str::limit($record->reason, 40)),

                TextColumn::make('date_range')
                    ->label('Tanggal')
                    ->state(function ($record): string {
                        if ($record->type === 'izin' && $record->start_date) {
                            $start = \Carbon\Carbon::parse($record->start_date)->format('d/m/y');
                            $end = $record->end_date
                                ? \Carbon\Carbon::parse($record->end_date)->format('d/m/y')
                                : $start;
                            return $start === $end ? $start : "$start - $end";
                        }

                        if ($record->type === 'lembur' && $record->overtime_date) {
                            return \Carbon\Carbon::parse($record->overtime_date)->format('d/m/y');
                        }
                        return '-';
                    }),

                TextColumn::make('hrd_status')
                    ->label('CEO')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        'pending' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'approved' => '✅ Disetujui',
                        'rejected' => '❌ Ditolak',
                        'pending' => '⏳ Pending',
                        default => $state,
                    }),
            ])

            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis Pengajuan')
                    ->options([
                        'izin' => 'Izin',
                        'lembur' => 'Lembur',
                    ]),

                SelectFilter::make('hrd_status')
                    ->label('Status CEO')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ]),
            ])
            ->actions([
                ActionGroup::make([

                    ViewAction::make()
                        ->label('Lihat')
                        ->icon('heroicon-o-eye')
                        ->color('info')
                        ->modalWidth('4xl')

                        ->infolist([

                            /*
                            |--------------------------------------------------
                            | 👤 DATA KARYAWAN
                            |--------------------------------------------------
                            */
                            \Filament\Infolists\Components\Section::make('👤 Data Karyawan')
                                ->schema([

                                    \Filament\Infolists\Components\TextEntry::make('employes.user.name')
                                        ->label('Nama'),

                                    \Filament\Infolists\Components\TextEntry::make('employes.position')
                                        ->label('Jabatan'),

                                    \Filament\Infolists\Components\TextEntry::make('employes.division.name')
                                        ->label('Divisi'),

                                    \Filament\Infolists\Components\TextEntry::make('created_at')
                                        ->label('Tanggal Pengajuan')
                                        ->dateTime('d F Y H:i'),

                                    \Filament\Infolists\Components\TextEntry::make('sisa_cuti')
                                        ->label('Sisa Cuti')
                                        ->badge()
                                        ->color('success')
                                        ->visible(fn ($record) =>
                                            $record->type === 'izin'
                                        ),
                                ])
                                ->columns(2),

                            /*
                            |--------------------------------------------------
                            | 📅 DETAIL IZIN
                            |--------------------------------------------------
                            */
                            \Filament\Infolists\Components\Section::make('📅 Detail Izin')
                                ->visible(fn ($record) =>
                                    $record->type === 'izin'
                                )
                                ->schema([

                                    \Filament\Infolists\Components\TextEntry::make('leave_type')
                                        ->label('Kategori Izin')
                                        ->formatStateUsing(fn ($state) =>
                                            $state
                                                ? ucfirst(str_replace('_', ' ', $state))
                                                : '-'
                                        ),

                                    \Filament\Infolists\Components\TextEntry::make('start_date')
                                        ->label('Tanggal Mulai')
                                        ->formatStateUsing(fn ($state) =>
                                            $state
                                                ? \Carbon\Carbon::parse($state)->translatedFormat('d F Y')
                                                : '-'
                                        ),

                                    \Filament\Infolists\Components\TextEntry::make('end_date')
                                        ->label('Tanggal Selesai')
                                        ->formatStateUsing(fn ($state) =>
                                            $state
                                                ? \Carbon\Carbon::parse($state)->translatedFormat('d F Y')
                                                : '-'
                                        ),

                                    \Filament\Infolists\Components\TextEntry::make('reason')
                                        ->label('Alasan')
                                        ->columnSpanFull(),
                                ])
                                ->columns(2),

                            /*
                            |--------------------------------------------------
                            | ⏱️ DETAIL LEMBUR
                            |--------------------------------------------------
                            */
                            \Filament\Infolists\Components\Section::make('⏱️ Detail Lembur')
                                ->visible(fn ($record) =>
                                    $record->type === 'lembur'
                                )
                                ->schema([

                                    \Filament\Infolists\Components\TextEntry::make('overtime_date')
                                        ->label('Tanggal Lembur')
                                        ->formatStateUsing(fn ($state) =>
                                            $state
                                                ? \Carbon\Carbon::parse($state)->translatedFormat('d F Y')
                                                : '-'
                                        ),

                                    \Filament\Infolists\Components\TextEntry::make('time_start')
                                        ->label('Jam Mulai'),

                                    \Filament\Infolists\Components\TextEntry::make('time_end')
                                        ->label('Jam Selesai'),

                                    \Filament\Infolists\Components\TextEntry::make('overtime_duration')
                                        ->label('Durasi')
                                        ->badge()
                                        ->color('success')
                                        ->formatStateUsing(fn ($state) =>
                                            $state ? $state . ' Jam' : '-'
                                        ),

                                    \Filament\Infolists\Components\TextEntry::make('reason')
                                        ->label('Keterangan')
                                        ->columnSpanFull(),
                                ])
                                ->columns(2),

                            /*
                            |--------------------------------------------------
                            | ✅ APPROVAL
                            |--------------------------------------------------
                            */
                            \Filament\Infolists\Components\Section::make('✅ Approval')
                                ->schema([

                                    // \Filament\Infolists\Components\TextEntry::make('manager_status')
                                    //     ->label('Status Manager')
                                    //     ->badge()
                                    //     ->formatStateUsing(fn ($state) => match ($state) {
                                    //         'approved' => '✅ Approved',
                                    //         'rejected' => '❌ Rejected',
                                    //         default => '⏳ Pending',
                                    //     })
                                    //     ->color(fn ($state) => match ($state) {
                                    //         'approved' => 'success',
                                    //         'rejected' => 'danger',
                                    //         default => 'warning',
                                    //     }),

                                    \Filament\Infolists\Components\TextEntry::make('manager_rejected_reason')
                                        ->label('Alasan Penolakan Manager')
                                        ->visible(fn ($record) =>
                                            $record->manager_status === 'rejected'
                                        ),

                                    \Filament\Infolists\Components\TextEntry::make('hrd_status')
                                        ->label('Status CEO')
                                        ->badge()
                                        ->formatStateUsing(fn ($state) => match ($state) {
                                            'approved' => '✅ Disetujui',
                                            'rejected' => '❌ Ditolak',
                                            default => '⏳ Pending',
                                        })
                                        ->color(fn ($state) => match ($state) {
                                            'approved' => 'success',
                                            'rejected' => 'danger',
                                            default => 'warning',
                                        }),

                                    \Filament\Infolists\Components\TextEntry::make('hrd_rejected_reason')
                                        ->label('Alasan Penolakan CEO')
                                        ->visible(fn ($record) =>
                                            $record->hrd_status === 'rejected'
                                        ),
                                ])
                                ->columns(2),
                        ]),

                    // APPROVE CEO
                    Action::make('approve_by_ceo')
                        ->label('Setujui')
                        ->color('success')
                        ->icon('heroicon-o-check-circle')
                        ->visible(fn ($record) =>
                            Filament::auth()->user()->id_roles == 1
                            && ($record->hrd_status === 'pending' || $record->hrd_status === null)
                        )
                        ->requiresConfirmation()
                        ->action(fn ($record) => $record->update([
                            'hrd_status' => 'approved',
                            'hrd_approved_by' => Filament::auth()->user()?->employe?->id,
                            'hrd_approved_at' => now(),
                        ])),

                    // REJECT CEO
                    Action::make('reject_by_ceo')
                        ->label('Tolak')
                        ->color('danger')
                        ->icon('heroicon-o-x-circle')
                        ->visible(fn ($record) =>
                            Filament::auth()->user()->id_roles == 1
                            && ($record->hrd_status === 'pending' || $record->hrd_status === null)
                        )
                        ->form([
                            Textarea::make('reason')
                                ->label('Alasan Penolakan')
                                ->required()
                                ->rows(3),
                        ])
                        ->action(fn ($record, array $data) => $record->update([
                            'hrd_status' => 'rejected',
                            'hrd_rejected_reason' => $data['reason'],
                            'hrd_approved_by' => Filament::auth()->user()?->employe?->id,
                            'hrd_approved_at' => now(),
                        ])),

                    EditAction::make()
                        ->label('Edit')
                        ->icon('heroicon-o-pencil')
                        ->color('warning')
                        ->visible(fn ($record) =>
                            Filament::auth()->user()->id_roles === 1
                            && ($record->hrd_status === 'pending' || $record->hrd_status === null)
                        ),

                    Tables\Actions\DeleteAction::make()
                        ->label('Hapus')
                        ->visible(fn ($record) =>
                            Filament::auth()->user()->id_roles === 1
                            && ($record->hrd_status === 'pending' || $record->hrd_status === null)
                        ),
                ])
            ], position: ActionsPosition::AfterCells)
            ->bulkActions([
                DeleteBulkAction::make()
                    ->label('Hapus Massal')
                    ->visible(fn () => Filament::auth()->user()->id_roles === 1),
            ]);
    }

    // 🔥 QUERY FIXED - TAMPILKAN SEMUA DATA (TIDAK ADA FILTER STATUS)
    public static function getEloquentQuery(): Builder
    {
        $user = Filament::auth()->user();
        
        $query = parent::getEloquentQuery()
            ->with(['employes.user', 'employes.division'])
            // HANYA karyawan dengan posisi atasan
            ->whereHas('employes', function ($q) {
                $q->whereIn('position', [
                    'Head Of Operational',
                    'Manager',
                    'Supervisor',
                ]);
            });
        
        // 🔥 HAPUS FILTER STATUS - biar semua data tampil (pending, approved, rejected)
        // Tidak ada where kondisi lagi!
        
        // Urutkan berdasarkan created_at terbaru
        $query->orderBy('created_at', 'desc');
        
        return $query;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHrdApprovals::route('/'),
            'edit' => Pages\EditHrdApproval::route('/{record}/edit'),
        ];
    }
}