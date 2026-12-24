<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Models\Order;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Read-only: order state only changes through OrderService. */
class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $modelLabel = 'đơn hàng';

    protected static ?string $pluralModelLabel = 'Đơn hàng';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Mã đơn')->searchable()->copyable(),
                TextColumn::make('event.title')->label('Sự kiện'),
                TextColumn::make('customer_email')->label('Email')->searchable(),
                TextColumn::make('total')->label('Tổng')->numeric(locale: 'vi')->suffix('đ'),
                TextColumn::make('status')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => self::statusLabels()[$state->value])
                    ->color(fn (OrderStatus $state) => match ($state) {
                        OrderStatus::Paid => 'success',
                        OrderStatus::Pending => 'warning',
                        OrderStatus::Expired => 'gray',
                        OrderStatus::RefundNeeded => 'danger',
                    }),
                TextColumn::make('created_at')->label('Tạo lúc')->dateTime('H:i d/m/Y', 'Asia/Ho_Chi_Minh')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([SelectFilter::make('status')->label('Trạng thái')->options(self::statusLabels())]);
    }

    /** @return array<string, string> */
    private static function statusLabels(): array
    {
        return [
            'pending' => 'Chờ thanh toán',
            'paid' => 'Đã thanh toán',
            'expired' => 'Hết hạn',
            'refund_needed' => 'Cần hoàn tiền',
        ];
    }

    public static function getPages(): array
    {
        return ['index' => ListOrders::route('/')];
    }
}
