<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CabangResource\Pages;
use App\Models\Cabang;
use App\Models\Employe;
use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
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
                    ->required()
                    ->maxLength(64)
                    ->unique(ignoreRecord: true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Cabang')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable(),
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
                                ->body("Cabang '{$record->name}' masih digunakan oleh {$jumlah} karyawan. Hapus dibatalkan.")
                                ->send();

                            // Batalkan delete tanpa error
                            $action->cancel();
                        }
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function ($records, DeleteBulkAction $action) {
                            foreach ($records as $record) {
                                $jumlah = Employe::where('cabang_id', $record->id)->count();

                                if ($jumlah > 0) {
                                    Notification::make()
                                        ->title('Gagal Hapus Cabang')
                                        ->danger()
                                        ->body("Cabang '{$record->name}' masih digunakan oleh {$jumlah} karyawan. Hapus dibatalkan.")
                                        ->send();

                                    // Batalkan bulk delete
                                    $action->cancel();
                                    break; // hentikan loop setelah ketemu satu cabang bermasalah
                                }
                            }
                        }),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            // Tambahkan relation employee / user jika perlu
        ];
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
