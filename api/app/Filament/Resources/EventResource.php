<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EventResource\Pages;
use App\Filament\Resources\EventResource\RelationManagers\TicketTypesRelationManager;
use App\Models\Event;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static ?string $modelLabel = 'sự kiện';

    protected static ?string $pluralModelLabel = 'Sự kiện';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Tên')->required()->maxLength(255)
                ->live(onBlur: true)
                // Fill the slug while creating. Changing it later would break links already shared.
                ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create'
                    ? $set('slug', Str::slug((string) $state)) : null),
            TextInput::make('slug')->label('Đường dẫn')->required()->alphaDash()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('venue')->label('Địa điểm')->required()->maxLength(255),
            DateTimePicker::make('starts_at')->label('Bắt đầu')->timezone('Asia/Ho_Chi_Minh')->seconds(false)->required(),
            Textarea::make('description')->label('Mô tả')->rows(5)->columnSpanFull(),
            Toggle::make('is_published')->label('Mở bán'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Tên')->searchable(),
                TextColumn::make('starts_at')->label('Bắt đầu')->dateTime('H:i d/m/Y', 'Asia/Ho_Chi_Minh')->sortable(),
                TextColumn::make('ticket_types_sum_reserved')->label('Đã giữ/bán')->sum('ticketTypes', 'reserved'),
                TextColumn::make('ticket_types_sum_quantity')->label('Tổng vé')->sum('ticketTypes', 'quantity'),
                IconColumn::make('is_published')->label('Mở bán')->boolean(),
            ])
            ->defaultSort('starts_at')
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [TicketTypesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEvents::route('/'),
            'create' => Pages\CreateEvent::route('/create'),
            'edit' => Pages\EditEvent::route('/{record}/edit'),
        ];
    }
}
