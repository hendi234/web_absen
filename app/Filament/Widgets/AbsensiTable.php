<?php

namespace App\Filament\Widgets;

use Filament\Tables\Table;
use App\Models\AbsensiHarian;
use Filament\Tables\Filters\Filter;
use Illuminate\Support\Facades\Auth;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\SelectColumn;
use Illuminate\Database\Eloquent\Builder;
use Filament\Widgets\TableWidget as BaseWidget;

class AbsensiTable extends BaseWidget
{
    protected int | string | array $columnSpan = 'full'; // Lebar tabel penuh
    protected static ?int $sort = 3;  // Urutan widget

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $query = AbsensiHarian::query();
                $user = Auth::user();

                if ($user) {
                    if ($user->id_roles == 2) {
                        // User biasa: hanya data absensinya sendiri
                        $query->where(function ($q) use ($user) {
                            $q->whereIn('id_attendance_in', function ($subQuery) use ($user) {
                                $subQuery->select('id')
                                    ->from('attendance_in')
                                    ->where('user_id', $user->id);
                            })->orWhereIn('id_attendance_out', function ($subQuery) use ($user) {
                                $subQuery->select('id')
                                    ->from('attendance_out')
                                    ->where('user_id', $user->id);
                            });
                        });

                    } elseif ($user->id_roles == 3) {

    // Atasan hanya lihat absennya sendiri
    $query->where(function ($q) use ($user) {
        $q->whereIn('id_attendance_in', function ($subQuery) use ($user) {
            $subQuery->select('id')
                ->from('attendance_in')
                ->where('user_id', $user->id);
        })->orWhereIn('id_attendance_out', function ($subQuery) use ($user) {
            $subQuery->select('id')
                ->from('attendance_out')
                ->where('user_id', $user->id);
        });
    });
}

                    // Admin lihat semua
                }

                return $query;
            })
            ->filters([
                Filter::make('tanggal')
                    ->form([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('to')->label('Sampai'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when($data['from'] ?? null, fn($query) => $query->whereDate('created_at', '>=', $data['from']))
                            ->when($data['to'] ?? null, fn($query) => $query->whereDate('created_at', '<=', $data['to']));
                    }),
            ])
            ->defaultPaginationPageOption(10)
            ->columns(
                Auth::user()->id_roles == 2 ? [

                    TextColumn::make('user.name')->label('Nama Karyawan'),

                    TextColumn::make('tanggal_absen')
                        ->label('Tanggal')
                        ->getStateUsing(fn($record) => \Carbon\Carbon::parse($record->created_at)->translatedFormat('d M Y'))
                        ->sortable(),

                    TextColumn::make('absenMasuk.time_attendance')
                        ->label('Waktu Masuk')
                        ->getStateUsing(fn($record) => $record->absenMasuk?->time_attendance 
                            ? \Carbon\Carbon::parse($record->absenMasuk->time_attendance)->format('H:i:s') 
                            : 'Belum absen masuk'),

                    TextColumn::make('absenMasuk.desc')
                        ->label('Keterangan Masuk')
                        ->getStateUsing(fn($record) => $record->absenMasuk?->desc ?? '-'),

                    TextColumn::make('absenKeluar.time_attendance')
                        ->label('Waktu Keluar')
                        ->getStateUsing(fn($record) => $record->absenKeluar?->time_attendance 
                            ? \Carbon\Carbon::parse($record->absenKeluar->time_attendance)->format('H:i:s') 
                            : 'Belum absen keluar'),

                    TextColumn::make('absenKeluar.desc')
                        ->label('Keterangan Keluar')
                        ->getStateUsing(fn($record) => $record->absenKeluar?->desc ?? '-'),

                    TextColumn::make('work_time')
                        ->label('Durasi Waktu Kerja')
                        ->getStateUsing(fn($record) => 
                            $record->absenMasuk
                            ? ($record->absenKeluar?->time_attendance 
                                ? $record->work_time 
                                : 'Belum selesai')
                            : 'Belum absen masuk'),

                    // TextColumn::make('lokasi_masuk')
                    //     ->label('Lokasi Masuk')
                    //     ->icon('heroicon-o-map-pin')
                    //     ->getStateUsing(fn($record) => "<a href='https://www.google.com/maps?q={$record->absenMasuk?->latitude},{$record->absenMasuk?->longitude}' target='_blank'>Lihat Lokasi</a>")
                    //     ->html()
                    //     ->tooltip('Klik untuk melihat lokasi'),

                    // TextColumn::make('lokasi_keluar')
                    //     ->label('Lokasi Keluar')
                    //     ->icon('heroicon-o-map-pin')
                    //     ->getStateUsing(fn($record) => "<a href='https://www.google.com/maps?q={$record->absenKeluar?->latitude},{$record->absenKeluar?->longitude}' target='_blank'>Lihat Lokasi</a>")
                    //     ->html()
                    //     ->tooltip('Klik untuk melihat lokasi'),

                    // ImageColumn::make('absenMasuk.foto')->label('Foto Masuk')->disk('public'),
                    // ImageColumn::make('absenKeluar.foto')->label('Foto Keluar')->disk('public'),

                ] : [

                    TextColumn::make('user.nip')->label('NIP')->searchable(),
                    TextColumn::make('user.name')->label('Nama Karyawan')->searchable(),
                    TextColumn::make('user.employe.position')->label('Jabatan')->searchable(),
                    TextColumn::make('user.employe.cabang.name')->label('Cabang')->searchable()->sortable(),
                    TextColumn::make('user.employe.division.name')->label('Divisi')->searchable()->sortable(),

                    TextColumn::make('tanggal_absen')
                        ->label('Tanggal')
                        ->getStateUsing(fn($record) => \Carbon\Carbon::parse($record->created_at)->translatedFormat('d M Y'))
                        ->sortable(),

                    TextColumn::make('absenMasuk.time_attendance')
                        ->label('Waktu Masuk')
                        ->getStateUsing(fn($record) => $record->absenMasuk?->time_attendance 
                            ? \Carbon\Carbon::parse($record->absenMasuk->time_attendance)->format('H:i:s') 
                            : 'Belum absen masuk'),

                    TextColumn::make('absenMasuk.desc')
                        ->label('Keterangan Masuk')
                        ->getStateUsing(fn($record) => $record->absenMasuk?->desc ?? '-'),

                    TextColumn::make('absenKeluar.time_attendance')
                        ->label('Waktu Keluar')
                        ->getStateUsing(fn($record) => $record->absenKeluar?->time_attendance 
                            ? \Carbon\Carbon::parse($record->absenKeluar->time_attendance)->format('H:i:s') 
                            : 'Belum absen keluar'),

                    TextColumn::make('absenKeluar.desc')
                        ->label('Keterangan Keluar')
                        ->getStateUsing(fn($record) => $record->absenKeluar?->desc ?? '-'),

                    TextColumn::make('work_time')
                        ->label('Durasi Waktu Kerja')
                        ->getStateUsing(fn($record) => 
                            $record->absenMasuk
                            ? ($record->absenKeluar?->time_attendance 
                                ? $record->work_time 
                                : 'Belum selesai')
                            : 'Belum absen masuk'),

                    TextColumn::make('lokasi_masuk')
                        ->label('Lokasi Masuk')
                        ->icon('heroicon-o-map-pin')
                        ->getStateUsing(fn($record) => "<a href='https://www.google.com/maps?q={$record->absenMasuk?->latitude},{$record->absenMasuk?->longitude}' target='_blank'>Lihat Lokasi</a>")
                        ->html()
                        ->tooltip('Klik untuk melihat lokasi'),

                    TextColumn::make('lokasi_keluar')
                        ->label('Lokasi Keluar')
                        ->icon('heroicon-o-map-pin')
                        ->getStateUsing(fn($record) => "<a href='https://www.google.com/maps?q={$record->absenKeluar?->latitude},{$record->absenKeluar?->longitude}' target='_blank'>Lihat Lokasi</a>")
                        ->html()
                        ->tooltip('Klik untuk melihat lokasi'),

                    ImageColumn::make('absenMasuk.foto')->label('Foto Masuk')->disk('public'),
                    ImageColumn::make('absenKeluar.foto')->label('Foto Keluar')->disk('public'),

                    // SelectColumn::make('status')->options(['0' => 'Pending','1' => 'Approve'])->disabled(fn () => Auth::user()?->id_roles === 2),
                    // TextColumn::make('updatedBy.name')->label('Di Approve Oleh')->searchable(),
                ]
            );
    }
}