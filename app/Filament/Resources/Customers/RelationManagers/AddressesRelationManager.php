<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Models\Address;
use App\Support\Digits;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('customers.addresses');
    }

    public function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(__('customers.empty_addresses'))
            ->columns([
                TextColumn::make('recipient_name')->label(__('customers.recipient')),
                TextColumn::make('mobile')->label(__('customers.mobile'))
                    ->formatStateUsing(fn (string $state) => Digits::toPersian($state)),
                TextColumn::make('address')->label(__('customers.address'))
                    ->state(fn (Address $record) => $record->summary())->wrap(),
                TextColumn::make('postal_code')->label(__('customers.postal_code'))
                    ->formatStateUsing(fn (string $state) => Digits::toPersian($state)),
            ]);
    }
}
