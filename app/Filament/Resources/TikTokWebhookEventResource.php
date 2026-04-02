<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TikTokWebhookEventResource\Pages;
use App\Models\TikTokWebhookEvent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TikTokWebhookEventResource extends Resource
{
    protected static ?string $model = TikTokWebhookEvent::class;
    protected static ?string $navigationIcon = 'heroicon-o-bolt';
    protected static ?string $navigationLabel = 'Webhook Events';
    protected static ?string $navigationGroup = 'TikTok Shop';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('event_type')->label('Event Type'),
            Forms\Components\TextInput::make('event_id')->label('Event ID'),
            Forms\Components\Toggle::make('signature_valid')->label('Signature Valid'),
            Forms\Components\DateTimePicker::make('processed_at')->label('Processed At'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Received')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('event_type')->label('Event Type')->searchable()->badge(),
                Tables\Columns\TextColumn::make('event_id')->label('Event ID')->limit(20),
                Tables\Columns\IconColumn::make('signature_valid')->label('Valid Sig')->boolean(),
                Tables\Columns\TextColumn::make('processed_at')->label('Processed')->dateTime()->placeholder('Pending'),
                Tables\Columns\TextColumn::make('shop.name')->label('Shop'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('signature_valid')->label('Signature Valid'),
                Tables\Filters\Filter::make('unprocessed')
                    ->label('Unprocessed')
                    ->query(fn ($query) => $query->whereNull('processed_at')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTikTokWebhookEvents::route('/'),
            'view'  => Pages\ViewTikTokWebhookEvent::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
