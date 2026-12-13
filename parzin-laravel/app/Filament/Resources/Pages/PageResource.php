<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\ManagePages;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocument;

    protected static ?string $navigationLabel = 'صفحه‌ساز';

    protected static ?string $modelLabel = 'صفحه';

    protected static ?string $pluralModelLabel = 'صفحه‌ساز';

    protected static string|UnitEnum|null $navigationGroup = 'محتوا';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('عنوان صفحه')
                    ->required(),
                TextInput::make('slug')
                    ->label('نامک / لینک')
                    ->helperText('آدرس عمومی: /p/نامک — درباره ما: /about')
                    ->required(),
                TextInput::make('excerpt')
                    ->label('خلاصه')
                    ->maxLength(500)
                    ->columnSpanFull(),
                Builder::make('blocks')
                    ->label('بلوک‌های صفحه‌ساز')
                    ->helperText('متن، عکس و فیلم نمونه را اضافه یا ویرایش کنید.')
                    ->blocks([
                        Block::make('heading')
                            ->label('عنوان')
                            ->schema([
                                TextInput::make('text')->label('متن عنوان')->required(),
                            ]),
                        Block::make('text')
                            ->label('متن و توضیح')
                            ->schema([
                                Textarea::make('text')->label('متن')->rows(5)->required(),
                            ]),
                        Block::make('image')
                            ->label('عکس')
                            ->schema([
                                TextInput::make('src')->label('آدرس عکس')->required(),
                                TextInput::make('alt')->label('توضیح عکس'),
                            ]),
                        Block::make('video')
                            ->label('فیلم')
                            ->schema([
                                TextInput::make('src')->label('آدرس فیلم یا پوستر')->required(),
                                TextInput::make('caption')->label('عنوان فیلم'),
                            ]),
                        Block::make('contact')
                            ->label('تماس با ما')
                            ->schema([
                                TextInput::make('email')->label('ایمیل'),
                                TextInput::make('phone')->label('تلفن'),
                                TextInput::make('address')->label('آدرس'),
                                TextInput::make('hours')->label('ساعات کاری'),
                                Textarea::make('note')->label('توضیح')->rows(3),
                            ]),
                    ])
                    ->collapsible()
                    ->columnSpanFull(),
                Textarea::make('body')
                    ->label('متن ساده (اختیاری)')
                    ->rows(3)
                    ->columnSpanFull(),
                Toggle::make('is_published')
                    ->label('منتشر شده')
                    ->required()
                    ->default(true),
                TextInput::make('sort_order')
                    ->label('ترتیب')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('عنوان')
                    ->searchable(),
                TextColumn::make('slug')
                    ->label('نامک')
                    ->searchable(),
                IconColumn::make('is_published')
                    ->label('انتشار')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->numeric()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePages::route('/'),
        ];
    }
}
