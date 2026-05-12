<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ManagerApprovalResource\Pages;
use App\Models\Request;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Components\{
    Section,
    Grid,
    Select,
    DatePicker,
    TextInput,
    Textarea,
    Hidden,
    Placeholder
};
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\ActionsPosition;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\Action;
use Carbon\Carbon;

class ManagerApprovalResource extends Resource
{
    protected static ?string $model = Request::class;

    protected static ?string $navigationIcon = 'heroicon-o-check-circle';
    protected static ?string $navigationLabel = 'Pembuatan Form manager';
    protected static ?string $pluralModelLabel = 'Pembuatan Manager';
    protected static ?string $navigationGroup = 'Pembuatan';
    protected static ?int $navigationSort = 2;

    /* ================= ACCESS ================= */

    public static function canAccess(): bool
    {
        return Filament::auth()->check()
            && Filament::auth()->user()?->id_roles === 3;
    }

    public static function canCreate(): bool
    {
        return Filament::auth()->check()
            && Filament::auth()->user()?->id_roles === 3;
    }

    // /*
    // |--------------------------------------------------
    // | HANYA BISA EDIT JIKA MASIH PENDING
    // |--------------------------------------------------
    // */
    // public static function canEdit($record): bool
    // {
    //     return $record
    //         && $record->manager_status === 'pending'
    //         && $record->hrd_status === 'pending';
    // }

    // /*
    // |--------------------------------------------------
    // | HANYA BISA DELETE JIKA MASIH PENDING
    // |--------------------------------------------------
    // */
    // public static function canDelete($record): bool
    // {
    //     return $record
    //         && $record->manager_status === 'pending'
    //         && $record->hrd_status === 'pending';
    // }

    /* ================= FORM ================= */

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form

            /*
            |--------------------------------------------------
            | DISABLE FORM JIKA SUDAH APPROVED / REJECTED
            |--------------------------------------------------
            */
            ->disabled(fn (?Request $record) =>
                $record &&
                (
                    $record->manager_status !== 'pending'
                    || $record->hrd_status !== 'pending'
                )
            )

            ->schema([

                /*
                |--------------------------------------------------
                | 👤 DATA KARYAWAN
                |--------------------------------------------------
                */
                Section::make('👤 Data Karyawan')
                    ->schema([

                        Hidden::make('employes_id')
                            ->default(fn () => Filament::auth()->user()?->employe?->id)
                            ->required(),

                        Placeholder::make('name')
                            ->label('Nama Lengkap')
                            ->content(fn ($record) =>
                                $record
                                    ? $record->employes?->user?->name
                                    : Filament::auth()->user()?->name
                            )
                            ->extraAttributes([
                                'class' => 'text-lg font-semibold'
                            ]),

                        Placeholder::make('position')
                            ->label('Jabatan')
                            ->content(fn ($record) =>
                                $record
                                    ? $record->employes?->position
                                    : Filament::auth()->user()?->employe?->position
                            ),

                        Placeholder::make('division')
                            ->label('Divisi')
                            ->content(fn ($record) =>
                                $record
                                    ? $record->employes?->division?->name
                                    : Filament::auth()->user()?->employe?->division?->name
                            ),
                    ])
                    ->columns(3),

                /*
                |--------------------------------------------------
                | 📌 JENIS PENGAJUAN
                |--------------------------------------------------
                */
                Section::make('📌 Jenis Pengajuan')
                    ->schema([

                        Select::make('type')
                            ->label('Pilih Kategori')
                            ->options([
                                'izin' => '✈️ Izin / Cuti',
                                'lembur' => '⏰ Lembur Kerja',
                            ])
                            ->required()
                            ->live()
                            ->native(false),
                    ]),

                /*
                |--------------------------------------------------
                | 📅 DETAIL IZIN / CUTI
                |--------------------------------------------------
                */
                Section::make('📅 Detail Izin / Cuti')
                    ->schema([

                        Grid::make(2)->schema([

                            Select::make('leave_type')
                                ->label('Kategori Izin')
                                ->options([
                                    'tidak_masuk' => '🚫 Tidak Masuk Kantor',
                                    'off_bulanan' => '📆 Off Bulanan',
                                    'cuti_tahunan' => '🏖️ Cuti Tahunan',
                                    'dinas' => '🏢 Dinas / Tugas Luar',
                                    'pribadi' => '🏠 Keperluan Pribadi',
                                    'pulang_cepat' => '🚗 Pulang Lebih Awal',
                                    'terlambat' => '⏰ Terlambat',
                                    'lain_lain' => '📝 Lain-lain',
                                ])
                                ->native(false)
                                ->searchable(),
                        ]),

                        Grid::make(2)->schema([

                            DatePicker::make('start_date')
                                ->label('Mulai Tanggal')
                                ->native(false)
                                ->displayFormat('d/m/Y'),

                            DatePicker::make('end_date')
                                ->label('Sampai Tanggal')
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->afterOrEqual('start_date'),
                        ]),
                    ])
                    ->visible(fn (Get $get) =>
                        $get('type') === 'izin'
                    ),

                /*
                |--------------------------------------------------
                | ⏱️ DETAIL LEMBUR
                |--------------------------------------------------
                */
                Section::make('⏱️ Detail Lembur')
                    ->schema([

                        Grid::make(3)->schema([

                            DatePicker::make('overtime_date')
                                ->label('Tanggal Lembur')
                                ->native(false)
                                ->required(),

                            TextInput::make('time_start')
                                ->label('Jam Mulai')
                                ->placeholder('Contoh: 08:00')
                                ->required()
                                ->live(debounce: 500)
                                ->afterStateUpdated(function (Get $get, Set $set) {
                                    self::syncOvertime($get, $set);
                                }),

                            TextInput::make('time_end')
                                ->label('Jam Selesai')
                                ->placeholder('Contoh: 17:00')
                                ->required()
                                ->live(debounce: 500)
                                ->afterStateUpdated(function (Get $get, Set $set) {
                                    self::syncOvertime($get, $set);
                                }),
                        ]),

                        TextInput::make('overtime_duration')
                            ->label('Total Jam')
                            ->readonly()
                            ->prefixIcon('heroicon-o-clock'),
                    ])
                    ->visible(fn (Get $get) =>
                        $get('type') === 'lembur'
                    ),

                /*
                |--------------------------------------------------
                | 📝 KETERANGAN
                |--------------------------------------------------
                */
                Section::make('📝 Keterangan')
                    ->schema([

                        Textarea::make('reason')
                            ->label('Alasan / Keterangan')
                            ->required()
                            ->rows(4),
                    ]),
            ]);
    }

    /* ================= TABLE ================= */

    public static function table(Table $table): Table
    {
        return $table

            /*
            |--------------------------------------------------
            | HANYA DATA PENDING YANG BISA DI CHECKLIST
            |--------------------------------------------------
            */
            ->checkIfRecordIsSelectableUsing(fn ($record) =>
                $record->manager_status === 'pending'
                && $record->hrd_status === 'pending'
            )

            ->columns([

                TextColumn::make('employes.user.name')
                    ->label('Pemohon')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) =>
                        $record->employes?->position ?? '-'
                    ),

                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'izin' => '✈️ Izin',
                        'lembur' => '⏰ Lembur',
                    })
                    ->color(fn ($state) => match ($state) {
                        'izin' => 'warning',
                        'lembur' => 'info',
                    }),

                TextColumn::make('reason')
                    ->label('Detail')
                    ->limit(30),

                TextColumn::make('date')
                    ->label('Waktu/Tanggal')
                    ->state(function ($record) {

                        if ($record->type === 'izin') {

                            $start = $record->start_date
                                ? Carbon::parse($record->start_date)->format('d/m/y')
                                : '-';

                            $end = $record->end_date
                                ? Carbon::parse($record->end_date)->format('d/m/y')
                                : $start;

                            return $start === $end
                                ? $start
                                : "$start - $end";
                        }

                        if ($record->type === 'lembur') {

                            return $record->overtime_date
                                ? Carbon::parse($record->overtime_date)->format('d/m/y')
                                : '-';
                        }

                        return '-';
                    }),

                TextColumn::make('hrd_status')
                    ->label('CEO')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'pending' => '⏳ Pending',
                        'approved' => '✅ Approved',
                        'rejected' => '❌ Rejected',
                        default => $state,
                    }),
            ])

            ->actions([

                Tables\Actions\ActionGroup::make([

                    /*
                    |--------------------------------------------------
                    | VIEW (SELALU ADA)
                    |--------------------------------------------------
                    */
                    Tables\Actions\ViewAction::make()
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
                                        ->date('d F Y'),

                                    \Filament\Infolists\Components\TextEntry::make('end_date')
                                        ->label('Tanggal Selesai')
                                        ->date('d F Y'),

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
                                        ->date('d F Y'),

                                    \Filament\Infolists\Components\TextEntry::make('time_start')
                                        ->label('Jam Mulai'),

                                    \Filament\Infolists\Components\TextEntry::make('time_end')
                                        ->label('Jam Selesai'),

                                    \Filament\Infolists\Components\TextEntry::make('overtime_duration')
                                        ->label('Durasi')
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

                                    \Filament\Infolists\Components\TextEntry::make('manager_status')
                                        ->label('Status Manager')
                                        ->badge()
                                        ->formatStateUsing(fn ($state) => match ($state) {
                                            'approved' => '✅ Approved',
                                            'rejected' => '❌ Rejected',
                                            default => '⏳ Pending',
                                        })
                                        ->color(fn ($state) => match ($state) {
                                            'approved' => 'success',
                                            'rejected' => 'danger',
                                            default => 'warning',
                                        }),

                                    \Filament\Infolists\Components\TextEntry::make('manager_rejected_reason')
                                        ->label('Alasan Penolakan Manager')
                                        ->visible(fn ($record) =>
                                            $record->manager_status === 'rejected'
                                        ),

                                    \Filament\Infolists\Components\TextEntry::make('hrd_status')
                                        ->label('Status HRD')
                                        ->badge()
                                        ->formatStateUsing(fn ($state) => match ($state) {
                                            'approved' => '✅ Approved',
                                            'rejected' => '❌ Ditolak',
                                            default => '⏳ Pending',
                                        })
                                        ->color(fn ($state) => match ($state) {
                                            'approved' => 'success',
                                            'rejected' => 'danger',
                                            default => 'warning',
                                        }),

                                    \Filament\Infolists\Components\TextEntry::make('hrd_rejected_reason')
                                        ->label('Alasan Penolakan HRD')
                                        ->visible(fn ($record) =>
                                            $record->hrd_status === 'rejected'
                                        ),
                                ])
                                ->columns(2),
                        ]),
                    /*
                    |--------------------------------------------------
                    | EDIT
                    | HANYA PENDING
                    |--------------------------------------------------
                    */
                    EditAction::make()
                        ->label('Edit')
                        ->icon('heroicon-o-pencil')
                        ->color('warning')
                        ->visible(fn ($record) =>
                            $record->manager_status === 'pending'
                            && $record->hrd_status === 'pending'
                        ),

                    /*
                    |--------------------------------------------------
                    | DELETE
                    | HANYA PENDING
                    |--------------------------------------------------
                    */
                    Tables\Actions\DeleteAction::make()
                        ->label('Hapus')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->visible(fn ($record) =>
                            $record->manager_status === 'pending'
                            && $record->hrd_status === 'pending'
                        ),

                    /*
                    |--------------------------------------------------
                    | APPROVE MANAGER
                    |--------------------------------------------------
                    */
                    Action::make('approve_manager')
                        ->label('Setujui')
                        ->color('success')
                        ->icon('heroicon-o-check-circle')
                        ->visible(fn ($record) =>
                            Filament::auth()->user()->id_roles == 3
                            && $record->manager_status === 'pending'
                            && $record->employes?->user?->id !== Filament::auth()->id()
                        )
                        ->requiresConfirmation()
                        ->action(fn ($record) => $record->update([
                            'manager_status' => 'approved',
                            'manager_approved_by' => Filament::auth()->user()?->employe?->id,
                            'manager_approved_at' => now(),
                        ])),

                    /*
                    |--------------------------------------------------
                    | REJECT MANAGER
                    |--------------------------------------------------
                    */
                    Action::make('reject_manager')
                        ->label('Tolak')
                        ->color('danger')
                        ->icon('heroicon-o-x-circle')
                        ->visible(fn ($record) =>
                            Filament::auth()->user()->id_roles == 3
                            && $record->manager_status === 'pending'
                            && $record->employes?->user?->id !== Filament::auth()->id()
                        )
                        ->form([
                            Textarea::make('reason')
                                ->label('Alasan Penolakan')
                                ->required()
                                ->rows(3),
                        ])
                        ->action(fn ($record, array $data) => $record->update([
                            'manager_status' => 'rejected',
                            'manager_rejected_reason' => $data['reason'],
                            'manager_approved_by' => Filament::auth()->user()?->employe?->id,
                            'manager_approved_at' => now(),
                        ])),
                ])
            ], position: ActionsPosition::AfterCells)

            ->bulkActions([

                DeleteBulkAction::make()
                    ->label('Hapus yang dipilih')
                    ->icon('heroicon-o-trash')
                    ->color('danger')

                    /*
                    |--------------------------------------------------
                    | HANYA BISA HAPUS DATA PENDING
                    |--------------------------------------------------
                    */
                    ->visible(fn () =>
                        Filament::auth()->user()?->id_roles === 3
                    )

                    ->requiresConfirmation()

                    ->action(function ($records) {

                        $records
                            ->filter(fn ($record) =>
                                $record->manager_status === 'pending'
                                && $record->hrd_status === 'pending'
                            )
                            ->each
                            ->delete();
                    }),
            ]);
    }

    /* ================= QUERY ================= */

    public static function getEloquentQuery(): Builder
    {
        $user = Filament::auth()->user();

        return parent::getEloquentQuery()
            ->with(['employes.user', 'employes.division'])
            ->where('employes_id', $user?->employe?->id)
            ->orderBy('created_at', 'desc');
    }

    /* ================= PAGES ================= */

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListManagerApprovals::route('/'),
            'create' => Pages\CreateManagerApproval::route('/create'),
            'edit' => Pages\EditManagerApproval::route('/{record}/edit'),
        ];
    }

    /*
    |--------------------------------------------------
    | AUTO HITUNG LEMBUR
    |--------------------------------------------------
    */
    private static function syncOvertime(Get $get, Set $set): void
    {
        $start = $get('time_start');
        $end = $get('time_end');

        if (!$start || !$end) {

            $set('overtime_duration', null);
            return;
        }

        try {

            if (strlen($start) <= 4 && !str_contains($start, ':')) {
                $start = substr($start, 0, -2) . ':' . substr($start, -2);
            }

            if (strlen($end) <= 4 && !str_contains($end, ':')) {
                $end = substr($end, 0, -2) . ':' . substr($end, -2);
            }

            $start = str_pad($start, 5, '0', STR_PAD_LEFT);
            $end = str_pad($end, 5, '0', STR_PAD_LEFT);

            $startTime = Carbon::createFromFormat('H:i', $start);
            $endTime = Carbon::createFromFormat('H:i', $end);

            if ($endTime->lessThan($startTime)) {
                $endTime->addDay();
            }

            $minutes = $startTime->diffInMinutes($endTime);
            $hours = $minutes / 60;

            $set('overtime_duration', round($hours, 1));

        } catch (\Exception $e) {

            $set('overtime_duration', null);
        }
    }
}