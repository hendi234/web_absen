<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DivisionResource\Pages;
use App\Models\Division;
use Filament\Forms;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Notifications\Notification;

class DivisionResource extends Resource
{
    protected static ?string $model = Division::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-office';
    protected static ?string $navigationGroup = 'Manajemen Karyawan';
    protected static ?string $navigationLabel = 'Divisi';

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label('Nama Divisi')
                    ->required()
                    ->unique(ignoreRecord: true),
            ]);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Divisi')
                    ->searchable(),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                Tables\Actions\DeleteAction::make()
                    ->before(function (Division $record, $action) {
                        $jumlah = $record->employes()->count();

                        if ($jumlah > 0) {
                            Notification::make()
                                ->title('Gagal Hapus Divisi')
                                ->danger()
                                ->body("Divisi '{$record->name}' masih digunakan oleh {$jumlah} karyawan. Hapus dibatalkan.")
                                ->send();

                            $action->cancel(); // batalkan delete tanpa error
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->before(function ($records, $action) {
                            foreach ($records as $record) {
                                $jumlah = $record->employes()->count();

                                if ($jumlah > 0) {
                                    Notification::make()
                                        ->title('Gagal Hapus Divisi')
                                        ->danger()
                                        ->body("Divisi '{$record->name}' masih digunakan oleh {$jumlah} karyawan. Hapus dibatalkan.")
                                        ->send();

                                    $action->cancel(); // batalkan bulk delete
                                    break;
                                }
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListDivisions::route('/'),
            'create' => Pages\CreateDivision::route('/create'),
            'edit'   => Pages\EditDivision::route('/{record}/edit'),
        ];
    }
}
