<?php

namespace App\Filament\Resources;

use Filament\Forms;
use App\Models\Role;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\RichEditor;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\RoleResource\Pages;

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
                TextInput::make('name')
                    ->required()
                    ->maxLength(64)
                    ->columnSpanFull(),
                RichEditor::make('desc')
                    ->required()
                    ->label('Deskripsi')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('desc')->label('Deskripsi')->html(),
                // TextColumn::make('createdBy.name')->label('Created By'),
                // TextColumn::make('updatedBy.name')->label('Updated By'),
                // TextColumn::make('deletedBy.name')->label('Deleted By'),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->before(function (Role $record, $action) {
                        // Cek apakah role punya user
                        $jumlah = $record->users()->count();

                        if ($jumlah > 0) {
                            Notification::make()
                                ->title('Gagal Hapus Role')
                                ->danger()
                                ->body("Role '{$record->name}' masih digunakan oleh {$jumlah} user. Hapus dibatalkan.")
                                ->send();

                            $action->cancel(); // batalkan hapus
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->before(function ($records, $action) {
                            foreach ($records as $record) {
                                $jumlah = $record->users()->count();
                                if ($jumlah > 0) {
                                    Notification::make()
                                        ->title('Gagal Hapus Role')
                                        ->danger()
                                        ->body("Role '{$record->name}' masih digunakan oleh {$jumlah} user. Hapus dibatalkan.")
                                        ->send();

                                    $action->cancel();
                                    break; // hentikan loop jika ada role bermasalah
                                }
                            }
                        }),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            // Tambahkan relation managers jika perlu
        ];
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
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
