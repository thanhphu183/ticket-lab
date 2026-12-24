<?php

namespace App\Filament\Resources\EventResource\RelationManagers;

use App\Models\TicketType;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TicketTypesRelationManager extends RelationManager
{
    protected static string $relationship = 'ticketTypes';

    protected static ?string $title = 'Loại vé';

    protected static ?string $modelLabel = 'loại vé';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Tên')->required()->maxLength(255),
            TextInput::make('price')->label('Giá (đ)')->integer()->minValue(10000)->maxValue(100000000)->required(),
            TextInput::make('quantity')->label('Số lượng')->integer()->required()
                ->minValue(fn (?TicketType $record) => max(1, $record?->reserved ?? 0)),
            TextInput::make('max_per_order')->label('Tối đa mỗi đơn')->integer()->minValue(1)->maxValue(100)->default(4)->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Tên'),
                TextColumn::make('price')->label('Giá')->numeric(locale: 'vi')->suffix('đ'),
                TextColumn::make('reserved')->label('Đã giữ/bán'),
                TextColumn::make('quantity')->label('Số lượng'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make()]);
    }
}
