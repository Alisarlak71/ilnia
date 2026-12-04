<?php

namespace App\Filament\Resources\BlogPosts;

use App\Filament\Resources\BlogPosts\Pages\CreateBlogPost;
use App\Filament\Resources\BlogPosts\Pages\EditBlogPost;
use App\Filament\Resources\BlogPosts\Pages\ListBlogPosts;
use App\Models\BlogPost;
use App\Support\Jalali;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class BlogPostResource extends Resource
{
    protected static ?string $model = BlogPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('blog.nav');
    }

    public static function getModelLabel(): string
    {
        return __('blog.admin_post');
    }

    public static function getPluralModelLabel(): string
    {
        return __('blog.admin_posts');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label(__('blog.post_title'))->required()->maxLength(160)
                ->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                    if (blank($get('slug'))) {
                        $set('slug', Str::slug($state ?? '', '-', null));
                    }
                }),
            TextInput::make('slug')->label(__('blog.slug'))->helperText(__('blog.slug_hint'))
                ->required()->maxLength(160)->rule('regex:/^[\pL\pN]+(?:-[\pL\pN]+)*$/uD')->unique(ignoreRecord: true),
            Select::make('blog_category_id')->label(__('blog.category'))
                ->relationship('category', 'name')->searchable()->preload()->required(),
            Textarea::make('excerpt')->label(__('blog.excerpt'))->rows(2)->maxLength(300)->columnSpanFull(),
            MarkdownEditor::make('body')->label(__('blog.body'))
                ->toolbarButtons([['heading', 'bold', 'italic', 'link'], ['bulletList', 'orderedList', 'blockquote'], ['undo', 'redo']])
                ->required()->maxLength(20000)->columnSpanFull(),
            FileUpload::make('cover_path')->label(__('blog.cover'))
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->disk('public')->directory('blog')->visibility('public')
                ->preventFilePathTampering()->maxSize(4096)->columnSpanFull(),
            TextInput::make('cover_alt')->label(__('blog.cover_alt'))->maxLength(255),
            DateTimePicker::make('published_at')->label(__('blog.published_at'))
                ->helperText(__('blog.publication_hint'))->seconds(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('blog.post_title'))->searchable()->sortable(),
                TextColumn::make('category.name')->label(__('blog.category')),
                TextColumn::make('published_at')->label(__('blog.published_at'))->sortable()
                    ->formatStateUsing(fn ($state) => Jalali::dateTime($state))
                    ->placeholder(__('blog.draft')),
                TextColumn::make('status')->label(__('blog.status'))->badge()
                    ->state(fn (BlogPost $record) => match (true) {
                        $record->published_at === null => __('blog.draft'),
                        $record->published_at->isFuture() => __('blog.scheduled'),
                        default => __('blog.published'),
                    }),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBlogPosts::route('/'),
            'create' => CreateBlogPost::route('/create'),
            'edit' => EditBlogPost::route('/{record}/edit'),
        ];
    }
}
