<?php

namespace App\Filament\Resources\ChatMessages;

use App\Filament\Resources\ChatMessages\Pages\ManageChatMessages;
use App\Models\ChatMessage;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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

class ChatMessageResource extends Resource
{
    protected static ?string $model = ChatMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'چت آنلاین';

    protected static ?string $modelLabel = 'پیام چت';

    protected static ?string $pluralModelLabel = 'پیام‌های چت';

    protected static string|UnitEnum|null $navigationGroup = 'پشتیبانی';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('session_id')
                    ->label('شناسه نشست')
                    ->required(),
                TextInput::make('name')
                    ->label('نام'),
                Textarea::make('message')
                    ->label('پیام')
                    ->required()
                    ->columnSpanFull(),
                Toggle::make('is_staff')
                    ->label('پاسخ پرسنل')
                    ->default(false)
                    ->required(),
                Toggle::make('is_read')
                    ->label('خوانده‌شده')
                    ->default(false)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('session_id')
                    ->label('نشست')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('نام')
                    ->searchable(),
                TextColumn::make('message')
                    ->label('پیام')
                    ->limit(50)
                    ->searchable(),
                IconColumn::make('is_staff')
                    ->label('پرسنل')
                    ->boolean(),
                IconColumn::make('is_read')
                    ->label('خوانده')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('تاریخ')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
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
            'index' => ManageChatMessages::route('/'),
        ];
    }
}
