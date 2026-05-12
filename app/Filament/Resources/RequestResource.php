<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RequestResource\Pages;
use App\Models\Request;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Placeholder;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Enums\ActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Auth;

class RequestResource extends Resource
{
    protected static ?string $model = Request::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Form karyawan';

    protected static ?string $pluralModelLabel = 'Pengajuan Form karyawan';

    protected static ?string $navigationGroup = 'Pengajuan';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([

            // 🔥 INI TARUH PALING ATAS
            Forms\Components\Hidden::make('employes_id')
              ->default(fn () => Filament::auth()->user()?->employe?->id)
              ->required(),


            
            /*
            |--------------------------------------------------------------------------
            | HEADER SECTION: EMPLOYEE INFO & STATUS
            |--------------------------------------------------------------------------
            */
             Grid::make(3)
                ->schema([
                    /*
                    |--------------------------------------------------------------------------
                    | DATA KARYAWAN
                    |--------------------------------------------------------------------------
                    */
                    Section::make('👤 Data Karyawan')
                        ->schema([
                            Placeholder::make('nama')
                                ->label('Nama Lengkap')
                                ->content(fn () =>
                                    Filament::auth()->user()?->employe?->user?->name ?? '-'
                                )
                                ->extraAttributes(['class' => 'text-lg font-semibold']),

                            Placeholder::make('jabatan')
                                ->label('Jabatan')
                                ->content(fn () =>
                                    Filament::auth()->user()?->employe?->position ?? '-'
                                )
                                ->extraAttributes(['class' => 'text-lg font-semibold']),

                            Placeholder::make('divisi')
                                ->label('Divisi')
                                ->content(fn () =>
                                    Filament::auth()->user()?->employe?->division?->name ?? '-'
                                ),

                           Placeholder::make('mulai_bergabung')
                                ->label('Tanggal Bergabung')
                                ->content(fn () =>
                                    Filament::auth()->user()?->employe?->created_at?->format('d-m-Y') ?? '-'
                                )
                                ->visible(
                                    fn (Get $get) =>
                                        $get('type') === 'izin'
                                        &&
                                        Filament::auth()->user()?->id_roles === 1
                                ),
                        ])
                        ->visible(fn (Get $get) => in_array($get('type'), ['izin', 'lembur', 'kas']))
                        ->columnSpan(1)
                        ->collapsible()
                        ->collapsed(false)
                        ->icon('heroicon-o-user'),

                    /*
                    |--------------------------------------------------------------------------
                    | DATA HR
                    |--------------------------------------------------------------------------
                    */
                    Section::make('🏢 Data HR')
                        ->schema([
                            TextInput::make('cuti_bersama')
                                ->label('Jumlah Cuti Bersama')
                                ->numeric()
                                ->default(0)
                                ->prefixIcon('heroicon-o-calendar'),

                            TextInput::make('cuti_tahunan')
                                ->label('Cuti Tahunan')
                                ->numeric()
                                ->default(0)
                                ->prefixIcon('heroicon-o-calendar-days'),

                            TextInput::make('sisa_cuti')
                                ->label('Sisa Cuti')
                                ->numeric()
                                ->default(0)
                                ->prefixIcon('heroicon-o-clock')
                                ->placeholder('Masukkan sisa cuti')
                        ])
                        ->visible(
                            fn (Get $get) =>
                                $get('type') === 'izin'
                                &&
                                Filament::auth()->user()?->id_roles === 1
                        )
                        ->columnSpan(1)
                        ->collapsible()
                        ->collapsed(false)
                        ->icon('heroicon-o-building-office'),
                                ]),

            /*
            |--------------------------------------------------------------------------
            | TYPE SELECTION
            |--------------------------------------------------------------------------
            */
            Section::make('📌 Jenis Pengajuan')
                ->compact()
                ->schema([
                    Select::make('type')
                        ->label('Pilih Kategori')
                        ->options([
                            'izin' => '✈️ Izin / Cuti',
                            'lembur' => '⏰ Lembur Kerja',
                            // 'kas' => '💰 Kas / Reimbursement',
                        ])
                        ->required()
                        ->live()
                        ->native(false)
                        ->columnSpanFull(),
                ]),

            /*
            |--------------------------------------------------------------------------
            | IZIN SECTION
            |--------------------------------------------------------------------------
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
                            ->required()
                            ->native(false)
                            ->searchable()
                            ->prefixIcon('heroicon-o-list-bullet'),

                        Grid::make(3)->schema([
                            TextInput::make('cuti_bersama')->label('Cuti Bersama')->numeric()->default(0)->readOnly()->prefixIcon('heroicon-o-calendar'),
                            TextInput::make('cuti_tahunan')->label('Cuti Tahunan')->numeric()->default(0)->readOnly()->prefixIcon('heroicon-o-calendar-days'),
                            TextInput::make('sisa_cuti')->label('Sisa Jatah')->numeric()->default(0)->readOnly()->extraInputAttributes(['class' => 'text-primary-600 font-bold']),
                        ])->visible(fn (Get $get) => $get('leave_type') === 'cuti_tahunan'),
                    ]),

                    Grid::make(2)->schema([
                        DatePicker::make('start_date')
                            ->label('Mulai Tanggal')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->prefixIcon('heroicon-o-calendar')
                            ->closeOnDateSelection(),

                        DatePicker::make('end_date')
                            ->label('Sampai Tanggal')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->prefixIcon('heroicon-o-calendar-days')
                            ->afterOrEqual('start_date'),
                    ]),
                ])
                ->visible(fn (Get $get) => $get('type') === 'izin')
                ->icon('heroicon-o-calendar')
                ->collapsible(),

            /*
            |--------------------------------------------------------------------------
            | LEMBUR SECTION (FINAL FIX - SAFE & NO NEGATIVE)
            |--------------------------------------------------------------------------
            */
            Section::make('⏱️ Detail Lembur')
                ->schema([
                    Grid::make(3)->schema([

                        DatePicker::make('overtime_date')
                            ->label('Tanggal Lembur')
                            ->native(false)
                            ->required()
                            ->prefixIcon('heroicon-o-calendar'),

                        TextInput::make('time_start')
                            ->label('Jam Mulai')
                            ->placeholder('Contoh: 1:00 / 08:00')
                            ->required()
                            ->regex('/^(?:[0-9]|0[0-9]|1[0-9]|2[0-3]):[0-5][0-9]$/')
                            ->validationMessages([
                                'regex' => 'Format jam benar contoh: 1:00, 08:00, 17:30',
                            ])
                            ->prefixIcon('heroicon-o-play')
                            ->live(),

                        TextInput::make('time_end')
                            ->label('Jam Selesai')
                            ->placeholder('Contoh: 17:00')
                            ->required()
                            ->regex('/^(?:[0-9]|0[0-9]|1[0-9]|2[0-3]):[0-5][0-9]$/')
                            ->validationMessages([
                                'regex' => 'Format jam benar contoh: 1:00, 08:00, 17:30',
                            ])
                            ->prefixIcon('heroicon-o-stop')
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set) {

                                $start = $get('time_start');
                                $end   = $get('time_end');

                                if (!$start || !$end) {
                                    $set('overtime_duration', null);
                                    return;
                                }

                                try {

                                    // otomatis ubah 1:00 jadi 01:00
                                    if (strlen($start) === 4) {
                                        $start = '0' . $start;
                                    }

                                    if (strlen($end) === 4) {
                                        $end = '0' . $end;
                                    }

                                    $startTime = \Carbon\Carbon::createFromFormat('H:i', $start);
                                    $endTime   = \Carbon\Carbon::createFromFormat('H:i', $end);

                                    // support lembur lewat tengah malam
                                    if ($endTime->lessThan($startTime)) {
                                        $endTime->addDay();
                                    }

                                    $diffInMinutes = $startTime->diffInMinutes($endTime);

                                    $diffInHours = $diffInMinutes / 60;

                                    $set('overtime_duration', round($diffInHours, 1));

                                } catch (\Exception $e) {

                                    $set('overtime_duration', null);

                                }
                            }),

                    ]),

                    TextInput::make('overtime_duration')
                        ->label('Total Durasi (Jam)')
                        ->numeric()
                        ->readonly()
                        ->prefixIcon('heroicon-o-clock')
                        ->helperText('Contoh: 08:00 - 17:00 = 9 jam')
                        ->extraInputAttributes([
                            'class' => 'font-bold text-primary-600'
                        ]),
                ])
                ->visible(fn (Get $get) => $get('type') === 'lembur')
                ->icon('heroicon-o-clock')
                ->collapsible(),

            /*
            |--------------------------------------------------------------------------
            | KAS SECTION
            |--------------------------------------------------------------------------
            */
            // Section::make('💰 Detail Kas / Reimbursement')
            //     ->schema([
            //         Grid::make(2)->schema([
            //             TextInput::make('amount')
            //                 ->label('Nominal')
            //                 ->numeric()
            //                 ->prefix('Rp')
            //                 ->required()
            //                 ->extraInputAttributes(['class' => 'text-lg font-bold text-success-600']),

            //             DatePicker::make('transaction_date')
            //                 ->label('Tanggal Transaksi')
            //                 ->native(false)
            //                 ->default(now()),

            //             Select::make('kas_category')
            //                 ->label('Kategori Biaya')
            //                 ->options([
            //                     'operasional' => '🏢 Operasional Kantor',
            //                     'transport' => '🚗 Transportasi',
            //                     'konsumsi' => '🍱 Konsumsi / Makan',
            //                     'perlengkapan' => '📦 Perlengkapan Kantor',
            //                     'lainnya' => '✨ Lainnya',
            //                 ])
            //                 ->native(false)
            //                 ->columnSpanFull(),
            //         ]),
            //     ])
            //     ->visible(fn (Get $get) => $get('type') === 'kas')
            //     ->icon('heroicon-o-banknotes')
            //     ->collapsible(),

            /*
            |--------------------------------------------------------------------------
            | KETERANGAN & ALASAN
            |--------------------------------------------------------------------------
            */
            Section::make('📝 Keterangan Tambahan')
                ->schema([
                    Textarea::make('reason')
                        ->label('')
                        ->required()
                        ->rows(4)
                        ->placeholder(fn (Get $get) => match ($get('type')) {
                            'lembur' => 'Contoh: Menyelesaikan laporan bulanan departemen IT...',
                            'izin' => 'Contoh: Acara keluarga di luar kota...',
                            'kas' => 'Contoh: Pembelian tinta printer Epson L3110...',
                            default => 'Tuliskan detail pengajuan di sini...',
                        }),
                ])
                ->columnSpanFull(),

            /*
            |--------------------------------------------------------------------------
            | TIME RANGE (OLD - KOMENTAR TIDAK DIHAPUS)
            |--------------------------------------------------------------------------
            | Forms\Components\TextInput::make('time_range')
            |     ->label('Jam / Waktu')
            |     ->placeholder('Contoh: 09:00 - 17:00 atau 2 hari')
            |     ->helperText('Format waktu atau durasi')
            |     ->visible(fn (Get $get) => in_array($get('type'), ['izin', 'lembur'])),
            */
        ]);
    }

    // =========================
    // INFO LIST (TARUH DI SINI)
    // =========================
    public static function infolist(\Filament\Infolists\Infolist $infolist): \Filament\Infolists\Infolist
    {
        return $infolist
            ->schema([

                /*
                |------------------------------------------------------------------
                | DATA KARYAWAN
                |------------------------------------------------------------------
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
                            ->visible(fn ($record) => $record->type === 'izin'),

                    ])
                    ->columns(3),

                /*
                |------------------------------------------------------------------
                | IZIN
                |------------------------------------------------------------------
                */
                \Filament\Infolists\Components\Section::make('📅 Detail Izin')
                    ->visible(fn ($record) => $record->type === 'izin')
                    ->schema([

                        \Filament\Infolists\Components\TextEntry::make('leave_type')
                            ->label('Kategori Izin')
                            ->formatStateUsing(fn ($state) =>
                                str_replace('_', ' ', ucfirst($state))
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
                |------------------------------------------------------------------
                | LEMBUR
                |------------------------------------------------------------------
                */
                \Filament\Infolists\Components\Section::make('⏱️ Detail Lembur')
                    ->visible(fn ($record) => $record->type === 'lembur')
                    ->schema([

                        \Filament\Infolists\Components\TextEntry::make('overtime_date')
                            ->label('Tanggal Lembur')
                            ->date('d F Y'),

                        \Filament\Infolists\Components\TextEntry::make('time_start')
                            ->label('Jam Mulai')
                            ->formatStateUsing(fn ($state) => $state ?: '-'),

                        \Filament\Infolists\Components\TextEntry::make('time_end')
                            ->label('Jam Selesai')
                            ->formatStateUsing(fn ($state) => $state ?: '-'),

                        \Filament\Infolists\Components\TextEntry::make('overtime_duration')
                            ->label('Durasi')
                            ->suffix(' Jam'),

                        \Filament\Infolists\Components\TextEntry::make('reason')
                            ->label('Keterangan')
                            ->columnSpanFull(),
            ])
            ->columns(2),
            /*
            |------------------------------------------------------------------
            | KAS
            |------------------------------------------------------------------
            */
            // \Filament\Infolists\Components\Section::make('💰 Detail Kas')
            //     ->visible(fn ($record) => $record->type === 'kas')
            //     ->schema([

            //         \Filament\Infolists\Components\TextEntry::make('transaction_date')
            //             ->label('Tanggal Transaksi')
            //             ->date('d F Y'),

            //         \Filament\Infolists\Components\TextEntry::make('kas_category')
            //             ->label('Kategori'),

            //         \Filament\Infolists\Components\TextEntry::make('amount')
            //             ->label('Nominal')
            //             ->money('IDR'),

            //         \Filament\Infolists\Components\TextEntry::make('reason')
            //             ->label('Keterangan')
            //             ->columnSpanFull(),

            //     ])
            //     ->columns(2),

            /*
            |------------------------------------------------------------------
            | APPROVAL
            |------------------------------------------------------------------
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
                        ->visible(fn ($record) => $record->manager_status === 'rejected')
                        ->placeholder('-'),

                    \Filament\Infolists\Components\TextEntry::make('hrd_status')
                        ->label('Status HRD')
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
                        ->label('Alasan Penolakan HRD')
                        ->visible(fn ($record) => $record->hrd_status === 'rejected')
                        ->placeholder('-'),

                ])
                ->columns(2),
                    ]);
        }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employes.user.name')
                    ->label('Pemohon')
                    ->searchable(query: function (Builder $query, string $search): Builder {

                        return $query->whereHas('employes.user', function ($q) use ($search) {
                                $q->where('name', 'like', "%{$search}%");
                            })

                            ->orWhereHas('employes', function ($q) use ($search) {
                                $q->where('position', 'like', "%{$search}%");
                            });
                    })
                    ->sortable()
                    ->description(fn ($record) => $record->employes?->position ?? '-')
                    ->icon('heroicon-o-user'),

                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->searchable()
                    ->color(fn (string $state) => match ($state) {
                        'izin' => 'warning',
                        'lembur' => 'info',
                        // 'kas' => 'success',
                    })
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'izin' => '✈️ Izin',
                        'lembur' => '⏰ Lembur',
                        // 'kas' => '💰 Kas',
                        default => $state,
                    }),

                TextColumn::make('details')
                    ->label('Detail Pengajuan')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where('leave_type', 'like', "%{$search}%")
                                    ->orWhere('kas_category', 'like', "%{$search}%")
                                    ->orWhere('reason', 'like', "%{$search}%");
                    })
                    ->state(function ($record): string {
                        if ($record->type === 'izin') {
                            return $record->leave_type
                                ? str_replace('_', ' ', ucfirst($record->leave_type))
                                : '-';
                        } elseif ($record->type === 'kas') {
                            return $record->kas_category
                                ? ucfirst($record->kas_category)
                                : 'Reimbursement';
                        }

                        return 'Kerja Lembur';
                    })
                    ->description(fn($record) => \Illuminate\Support\Str::limit($record->reason, 30)),

                TextColumn::make('date_range')
                    ->label('Waktu/Tanggal')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query
                            ->orWhereDate('start_date', $search)
                            ->orWhereDate('end_date', $search)
                            ->orWhereDate('overtime_date', $search)
                            ->orWhereDate('created_at', $search);
                    })
                    ->state(function ($record): string {
                        if ($record->type === 'izin' && $record->start_date) {
                            $start = \Carbon\Carbon::parse($record->start_date)->format('d/m/y');
                            $end = $record->end_date
                                ? \Carbon\Carbon::parse($record->end_date)->format('d/m/y')
                                : $start;

                            return $start === $end ? $start : "$start - $end";
                        } elseif ($record->type === 'lembur' && $record->overtime_date) {
                            return \Carbon\Carbon::parse($record->overtime_date)->format('d/m/y');
                        }

                        return $record->created_at->format('d/m/y');
                    }),

                // TextColumn::make('amount')
                //     ->label('Nominal')
                //     ->money('IDR', true)
                //     ->visible(fn($livewire) => true) 
                //     ->color('success')
                //     ->weight('bold')
                //     ->placeholder('-'),

                TextColumn::make('approval_manager')
                    ->label('Manager')
                    ->badge()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('managerApprover.user', function ($q) use ($search) {
                            $q->where('name', 'like', "%{$search}%");
                        });
                    })
                    ->color(fn ($record) => match ($record->manager_status) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                    })
                    ->state(fn ($record) => match ($record->manager_status) {
                        'pending' => '⏳ Pending',
                        'approved' => '✅ Approved',
                        'rejected' => '❌ Rejected',
                    }),

                TextColumn::make('approval_hrd')
                    ->label('HRD')
                    ->badge()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('hrdApprover.user', function ($q) use ($search) {
                            $q->where('name', 'like', "%{$search}%");
                        });
                    })
                    ->color(fn ($record) => match ($record->hrd_status) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                    })
                    ->state(fn ($record) => match ($record->hrd_status) {
                        'pending' => '⏳ Pending',
                        'approved' => '✅ Disetujui',
                        'rejected' => '❌ Ditolak',
                    }),

                // =========================
                // CEO (HANYA MANAGER & ADMIN)
                // =========================
                // TextColumn::make('approval_ceo')
                //     ->label('CEO')
                //     ->badge()
                //     ->visible(fn () =>
                //         in_array(Filament::auth()->user()->id_roles, [1, 3])
                //     )
                //     ->color(fn ($record) => match ($record->hrd_status) {
                //         'pending' => 'warning',
                //         'approved' => 'success',
                //         'rejected' => 'danger',
                //     })
                //     ->state(fn ($record) => match ($record->hrd_status) {
                //         'pending' => '⏳ Pending',
                //         'approved' => '✅ Approved',
                //         'rejected' => '❌ Rejected',
                //     }),
                /*
                |--------------------------------------------------------------------------
                | TIME RANGE COLUMN (OLD - DI COMMENT)
                |--------------------------------------------------------------------------
                | Tables\Columns\TextColumn::make('time_range')
                |     ->label('Jam / Waktu')
                |     ->toggleable(),
                */

                TextColumn::make('managerApprover.user.name')
                    ->label('Manager')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->icon('heroicon-o-user'),

                TextColumn::make('hrdApprover.user.name')
                    ->label('HRD')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->icon('heroicon-o-check-badge'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('type')->label('Jenis Pengajuan')->options(['izin' => 'Izin', 'lembur' => 'Lembur', 'kas' => 'Kas']),
                SelectFilter::make('status')->label('Status')->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from')->label('Dari'),
                        DatePicker::make('created_until')->label('Sampai'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['created_from'], fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['created_until'], fn ($q, $date) => $q->whereDate('created_at', '<=', $date))),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([

                    // =========================
                    // VIEW
                    // =========================
                    Tables\Actions\ViewAction::make()
                       ->label('Lihat')
                       ->icon('heroicon-o-eye')
                       ->color('info')
                       ->modalWidth('3xl'),

                    // =========================
                    // APPROVE MANAGER
                    // =========================
                    Action::make('approve_manager')
                        ->label('Approve Manager')
                        ->color('success')
                        ->icon('heroicon-o-check')
                        ->visible(fn ($record) =>
                            Filament::auth()->user()->id_roles == 3
                            && $record->manager_status === 'pending'
                            && $record->employes?->user?->id !== Filament::auth()->id()
                        )
                        ->action(fn ($record) => $record->update([
                            'manager_status' => 'approved',
                            'manager_approved_by' => Filament::auth()->user()?->employe?->id,
                            'manager_approved_at' => now(),
                        ])),
                        
                    // =========================
                    // REJECT MANAGER
                    // =========================
                    Action::make('reject_manager')
                        ->label('Reject Manager')
                        ->color('danger')
                        ->icon('heroicon-o-x-circle')
                        ->visible(fn ($record) =>
                            Filament::auth()->user()->id_roles == 3
                            && $record->manager_status === 'pending'
                            && $record->employes?->user?->id !== Filament::auth()->id()
                        )
                        ->form([
                            Textarea::make('reason')->required(),
                        ])
                        ->action(fn ($record, array $data) => $record->update([
                            'manager_status' => 'rejected',
                            'manager_rejected_reason' => $data['reason'],
                        ])),

                    // =========================
                    // APPROVE HRD (ACC)
                    // =========================
                    Action::make('approve_hrd')
                        ->label('Acc')
                        ->color('success')
                        ->icon('heroicon-o-check-circle')
                        ->visible(fn ($record) =>
                            Filament::auth()->user()->id_roles == 1
                            && $record->manager_status === 'approved'
                            && $record->hrd_status === 'pending'
                        )
                        ->action(fn ($record) => $record->update([
                            'hrd_status' => 'approved',
                            'hrd_approved_by' => Filament::auth()->user()?->employe?->id,
                            'hrd_approved_at' => now(),
                        ])),

                    // =========================
                    // REJECT HRD (TIDAK ACC) - BARU!
                    // =========================
                    Action::make('reject_hrd')
                        ->label('Tidak Acc')
                        ->color('danger')
                        ->icon('heroicon-o-x-circle')
                        ->visible(fn ($record) =>
                            Filament::auth()->user()->id_roles == 1
                            && $record->manager_status === 'approved'
                            && $record->hrd_status === 'pending'
                        )
                        ->form([
                            Textarea::make('reason')
                                ->label('Alasan Penolakan')
                                ->required()
                                ->rows(3)
                                ->placeholder('Masukkan alasan penolakan...'),
                        ])
                        ->action(fn ($record, array $data) => $record->update([
                            'hrd_status' => 'rejected',
                            'hrd_rejected_reason' => $data['reason'],
                            'hrd_approved_by' => Filament::auth()->user()?->employe?->id,
                            'hrd_approved_at' => now(),
                        ])),

                    // =========================
                    // EDIT (HANYA PENDING)
                    // =========================
                    EditAction::make()
                        ->visible(fn ($record) =>
                            $record->manager_status === 'pending' &&
                            $record->hrd_status === 'pending'
                        )
                        ->color('warning'),

                    // =========================
                    // DELETE (HANYA PENDING)
                    // =========================
                    Tables\Actions\DeleteAction::make()
                        ->visible(function ($record) {
                            $user = Filament::auth()->user();
                            if ($user->id_roles === 1) {
                                return true;
                            }
                            return $record->employes?->user?->id === $user->id
                                && $record->manager_status === 'pending'
                                && $record->hrd_status === 'pending';
                        }),

                ])
            ], position: ActionsPosition::AfterCells)
            ->bulkActions([
                DeleteBulkAction::make()
                    ->visible(fn () =>
                        Filament::auth()->user()->id_roles === 1
                    ),
            ]);
    }

   public static function getEloquentQuery(): Builder
{
    $user = Filament::auth()->user();
    $employe = $user?->employe;

    return parent::getEloquentQuery()
        ->with([
            'employes.user',
            'managerApprover.user',
            'hrdApprover.user',
        ])
        ->when($user, function ($query) use ($user, $employe) {

            // =========================
            // KARYAWAN (lihat sendiri saja)
            // =========================
            if ($user->id_roles === 2) {
                return $query
                    ->where('employes_id', $employe?->id)
                    ->whereHas('employes', function ($q) {
                        $q->whereNotIn('position', [
                            'Head Of Operational',
                            'Manager',
                            'Supervisor',
                        ]);
                    });
            }

            // =========================
            // MANAGER / ADMIN / HRD
            // =========================
            if (in_array($user->id_roles, [1, 3])) {
                return $query->whereHas('employes', function ($q) {
                    $q->whereNotIn('position', [
                        'Head Of Operational', // ❌ RAHMAN hilang
                    ]);
                });
            }

            return $query->whereRaw('0 = 1');
        });
}

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRequests::route('/'),
            'create' => Pages\CreateRequest::route('/create'),
            'edit' => Pages\EditRequest::route('/{record}/edit'),
        ];
    }
}