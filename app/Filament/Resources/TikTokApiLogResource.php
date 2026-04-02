<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TikTokApiLogResource\Pages;
use App\Models\TikTokApiLog;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TikTokApiLogResource extends Resource
{
    protected static ?string $model = TikTokApiLog::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'API Logs';
    protected static ?string $navigationGroup = 'TikTok Shop';
    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('method')->label('Method'),
            Forms\Components\TextInput::make('path')->label('Path'),
            Forms\Components\TextInput::make('response_code')->label('Status Code'),
            Forms\Components\Textarea::make('response_body')->label('Response Body')->rows(10),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Time')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('method')->label('Method')->badge(),
                Tables\Columns\TextColumn::make('path')->label('Path')->limit(50)->searchable(),
                Tables\Columns\TextColumn::make('response_code')->label('Status')
                    ->badge()
                    ->color(fn ($state) => $state >= 400 ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('duration_ms')->label('ms')->sortable(),
                Tables\Columns\TextColumn::make('shop.name')->label('Shop'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('method')
                    ->options(['GET' => 'GET', 'POST' => 'POST']),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTikTokApiLogs::route('/'),
            'view'  => Pages\ViewTikTokApiLog::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
