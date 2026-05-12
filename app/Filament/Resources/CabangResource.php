<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CabangResource\Pages;
use App\Models\Cabang;
use App\Models\Employe;
use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea; // Tambahkan ini
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Notifications\Notification;

class CabangResource extends Resource
{
    protected static ?string $model = Cabang::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-office';
    protected static ?string $navigationLabel = 'Cabang';
    protected static ?string $pluralModelLabel = 'Cabang';
    protected static ?string $navigationGroup = 'Master Data';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label('Nama Cabang')
                    ->placeholder('Contoh: SMA Harapan Jaya - Cengkareng')
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true)
                    ->columnSpanFull(),

                Textarea::make('address')
                    ->label('Alamat Lengkap')
                    ->placeholder('Masukkan alamat lengkap cabang...')
                    ->rows(3)
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Cabang')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('address')
                    ->label('Alamat')
                    ->limit(50) // Agar tidak kepanjangan di tabel
                    ->searchable(),

                TextColumn::make('employes_count') // Menampilkan jumlah karyawan otomatis
                    ->label('Total Karyawan')
                    ->counts('employes')
                    ->badge()
                    ->color('info'),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (Cabang $record, DeleteAction $action) {
                        $jumlah = Employe::where('cabang_id', $record->id)->count();

                        if ($jumlah > 0) {
                            Notification::make()
                                ->title('Gagal Hapus Cabang')
                                ->danger()
                                ->body("Cabang '{$record->name}' masih digunakan oleh {$jumlah} karyawan. Silakan pindahkan data karyawan terlebih dahulu.")
                                ->send();

                            $action->cancel();
                        }
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function ($records, DeleteBulkAction $action) {
                            foreach ($records as $record) {
                                if (Employe::where('cabang_id', $record->id)->exists()) {
                                    Notification::make()
                                        ->title('Gagal Hapus Masal')
                                        ->danger()
                                        ->body("Salah satu cabang yang dipilih masih memiliki data karyawan.")
                                        ->send();

                                    $action->cancel();
                                    break; 
                                }
                            }
                        }),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCabangs::route('/'),
            'create' => Pages\CreateCabang::route('/create'),
            'edit' => Pages\EditCabang::route('/{record}/edit'),
        ];
    }
}