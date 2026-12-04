<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\AddressesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\OrdersRelationManager;
use App\Models\User;
use App\Support\Digits;
use App\Support\Jalali;
use App\Support\Mobile;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'customers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'فروش';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('customers.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('customers.plural');
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        if ($record === null) {
            return null;
        }

        return $record->name ?: (Digits::toPersian($record->mobile) ?: __('customers.unknown_name'));
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where(fn (Builder $query) => $query->where('is_admin', false)->orWhereHas('orders'))
            ->select(['id', 'name', 'mobile', 'email', 'created_at'])
            ->withCount('orders');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('customers.search'))
            ->emptyStateHeading(__('customers.empty'))
            ->columns([
                TextColumn::make('name')->label(__('customers.name'))->searchable()
                    ->placeholder(__('customers.unknown_name')),
                TextColumn::make('mobile')->label(__('customers.mobile'))
                    ->formatStateUsing(fn (?string $state) => Digits::toPersian($state))
                    ->placeholder(__('customers.missing'))
                    ->searchable(query: fn (Builder $query, string $search) => $query
                        ->whereLike('mobile', '%'.(Mobile::normalize($search) ?? Digits::toEnglish($search)).'%')),
                TextColumn::make('email')->label(__('customers.email'))->searchable()
                    ->placeholder(__('customers.missing'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('orders_count')->label(__('customers.orders_count'))
                    ->formatStateUsing(fn (int $state) => Digits::toPersian($state))->sortable(),
                TextColumn::make('created_at')->label(__('customers.joined'))
                    ->formatStateUsing(fn ($state) => Jalali::date($state))->sortable(),
            ])
            ->recordActions([ViewAction::make()->label(__('customers.open_profile'))]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('customers.profile'))
                ->columns(['sm' => 2, 'lg' => 3])
                ->schema([
                    TextEntry::make('name')->label(__('customers.name'))->placeholder(__('customers.missing')),
                    TextEntry::make('mobile')->label(__('customers.mobile'))->placeholder(__('customers.missing'))
                        ->formatStateUsing(fn (?string $state) => Digits::toPersian($state))
                        ->copyable()->copyableState(fn (User $record) => $record->mobile),
                    TextEntry::make('email')->label(__('customers.email'))->placeholder(__('customers.missing')),
                    TextEntry::make('created_at')->label(__('customers.joined'))
                        ->formatStateUsing(fn ($state) => Jalali::dateTime($state)),
                    TextEntry::make('orders_count')->label(__('customers.orders_count'))
                        ->formatStateUsing(fn (int $state) => Digits::toPersian($state)),
                ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [OrdersRelationManager::class, AddressesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => ViewCustomer::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
