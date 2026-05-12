<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RoleResource\Pages;
use App\Models\Role;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Manajemen Pengguna';
    protected static ?string $pluralLabel = 'Role';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(64)
                    ->columnSpanFull(),
                
                Forms\Components\Textarea::make('desc')
                    ->required()
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('desc')->label('Deskripsi')->limit(50),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([]) // Filter dikosongkan
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->label('Hapus Permanen')
                    ->before(function (Role $record, Tables\Actions\DeleteAction $action) {
                        $jumlah = $record->users()->count();
                        if ($jumlah > 0) {
                            Notification::make()
                                ->title('Gagal Hapus')
                                ->danger()
                                ->body("Role masih digunakan oleh {$jumlah} user.")
                                ->send();
                            $action->cancel();
                        }
                    })
                    ->using(fn (Role $record) => $record->forceDelete()), // Paksa hapus dari DB
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->before(function ($records, Tables\Actions\DeleteBulkAction $action) {
                            foreach ($records as $record) {
                                if ($record->users()->count() > 0) {
                                    Notification::make()
                                        ->title('Gagal Hapus Massal')
                                        ->danger()
                                        ->body("Salah satu role masih memiliki user aktif.")
                                        ->send();
                                    $action->cancel();
                                    break;
                                }
                            }
                        })
                        ->using(fn ($records) => $records->each->forceDelete()), // Paksa hapus massal dari DB
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}