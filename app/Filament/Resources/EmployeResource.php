<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Employe;
use App\Models\Division;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\ImageColumn;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\EmployeResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\EmployeResource\RelationManagers;
use Filament\Forms\Components\Grid;

class EmployeResource extends Resource
{
    protected static ?string $model = Employe::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Manajemen Pengguna';

    protected static ?string $pluralLabel = 'Karyawan';

   public static function form(Form $form): Form
{
    return $form
        ->schema([
            // FOTO
            FileUpload::make('avatar')
                ->disk('karyawan')
                ->image()
                ->label('Foto')
                ->columnSpanFull(),

            // DATA IDENTITAS
            Grid::make(2)
                ->schema([
                    TextInput::make('nip')
                        ->label('NIP')
                        ->required()
                        ->maxLength(16),

                    TextInput::make('name')
                        ->label('Nama')
                        ->required()
                        ->maxLength(64),
                ]),

            // JABATAN & EMAIL
            Grid::make(2)
                ->schema([
                    TextInput::make('position')
                        ->label('Jabatan')
                        ->required()
                        ->maxLength(64),

                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->required()
                        ->maxLength(64),
                ]),

            // DIVISI & CABANG
            Grid::make(2)
                ->schema([
                    Select::make('division_id')
                        ->label('Divisi')
                        ->relationship('division', 'name')
                        ->searchable()
                        ->required(),

                    Select::make('cabang_id')
                        ->label('Cabang')
                        ->relationship('cabang', 'name')
                        ->searchable()
                        ->required(),
                ]),

            // TANGGAL & PENDIDIKAN
            Grid::make(2)
                ->schema([
                    DatePicker::make('join_date')
                        ->label('Tanggal Bergabung')
                        ->required()
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->prefixIcon('heroicon-o-calendar'),

                    TextInput::make('education')
                        ->label('Pendidikan')
                        ->default('-')
                        ->required()
                        ->maxLength(64),
                ]),
        ]);
}

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('avatar')
                    ->disk('karyawan')
                    ->circular()
                    ->size(80)
                    ->label('Foto'),
                TextColumn::make('nip')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable()
                    ->label('Nama'),
                TextColumn::make('email')
                    ->searchable(),
                TextColumn::make('division.name')
                    ->label('Divisi')
                    ->searchable(),
                TextColumn::make('cabang.name')
                    ->label('Cabang')
                    ->searchable(),
                // TextColumn::make('position')
                //     ->searchable()
                //     ->label('Jabatan'),
                // TextColumn::make('education')
                //     ->label('Pendidikan')
                //     ->sortable(),
                // TextColumn::make('join_date')
                //     ->date()
                //     ->label('Tanggal Bergabung')
                //     ->sortable(),
                TextColumn::make('createdBy.name')
                    ->label('Created By'),
                // TextColumn::make('updatedBy.name')
                //     ->label("Updated by"),
                // TextColumn::make('deletedBy.name')
                //     ->label("Deleted by"),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->forceDelete()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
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
            'index' => Pages\ListEmployes::route('/'),
            'create' => Pages\CreateEmploye::route('/create'),
            'edit' => Pages\EditEmploye::route('/{record}/edit'),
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
