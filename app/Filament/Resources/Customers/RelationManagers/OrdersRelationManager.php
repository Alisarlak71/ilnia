<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\Digits;
use App\Support\Jalali;
use App\Support\Toman;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('customers.orders');
    }

    public function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(__('customers.empty_orders'))
            ->columns([
                TextColumn::make('number')->label(__('customers.order_number'))->searchable()
                    ->formatStateUsing(fn (string $state) => Digits::toPersian($state)),
                TextColumn::make('status')->label(__('customers.order_status'))->badge(),
                TextColumn::make('total')->label(__('customers.order_total'))
                    ->formatStateUsing(fn (int $state) => Toman::format($state)),
                TextColumn::make('created_at')->label(__('customers.order_date'))
                    ->formatStateUsing(fn ($state) => Jalali::dateTime($state)),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('customers.order_status'))->options(OrderStatus::class),
            ])
            ->recordActions([
                Action::make('openOrder')
                    ->label(__('customers.open_order'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Order $record) => OrderResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
