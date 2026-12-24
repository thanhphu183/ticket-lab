<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TicketResource\Pages\ListTickets;
use App\Models\Ticket;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static ?string $modelLabel = 'vé';

    protected static ?string $pluralModelLabel = 'Vé và check-in';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Mã vé (nội dung QR)')->searchable(),
                TextColumn::make('order.event.title')->label('Sự kiện'),
                TextColumn::make('ticketType.name')->label('Loại'),
                TextColumn::make('order.customer_name')->label('Người mua'),
                TextColumn::make('checked_in_at')->label('Check-in')->dateTime('H:i d/m/Y', 'Asia/Ho_Chi_Minh')->placeholder('Chưa'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('checkIn')
                    ->label('Check-in')
                    ->visible(fn (Ticket $record) => $record->checked_in_at === null)
                    ->action(function (Ticket $record) {
                        // Conditional update: two gates scanning the same ticket cannot both succeed.
                        $first = Ticket::whereKey($record->id)->whereNull('checked_in_at')->update(['checked_in_at' => now()]);
                        $first
                            ? Notification::make()->title('Đã check-in')->success()->send()
                            : Notification::make()->title('Vé này đã được dùng')->danger()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTickets::route('/')];
    }
}
