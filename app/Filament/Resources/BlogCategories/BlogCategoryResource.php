<?php

namespace App\Filament\Resources\BlogCategories;

use App\Filament\Resources\BlogCategories\Pages\CreateBlogCategory;
use App\Filament\Resources\BlogCategories\Pages\EditBlogCategory;
use App\Filament\Resources\BlogCategories\Pages\ListBlogCategories;
use App\Models\BlogCategory;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use UnitEnum;

class BlogCategoryResource extends Resource
{
    protected static ?string $model = BlogCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('blog.nav');
    }

    public static function getModelLabel(): string
    {
        return __('blog.admin_category');
    }

    public static function getPluralModelLabel(): string
    {
        return __('blog.admin_categories');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('blog.name'))->required()->maxLength(120)
                ->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                    if (blank($get('slug'))) {
                        $set('slug', Str::slug($state ?? '', '-', null));
                    }
                }),
            TextInput::make('slug')->label(__('blog.slug'))->helperText(__('blog.slug_hint'))
                ->required()->maxLength(120)->rule('regex:/^[\pL\pN]+(?:-[\pL\pN]+)*$/uD')->unique(ignoreRecord: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('blog.name'))->searchable()->sortable(),
                TextColumn::make('posts_count')->label(__('blog.admin_posts'))->counts('posts'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function canDelete(Model $record): bool
    {
        return parent::canDelete($record) && ! $record->posts()->exists();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBlogCategories::route('/'),
            'create' => CreateBlogCategory::route('/create'),
            'edit' => EditBlogCategory::route('/{record}/edit'),
        ];
    }
}
