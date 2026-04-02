<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TikTokShopResource\Pages;
use App\Jobs\SyncOrdersJob;
use App\Jobs\SyncProductsJob;
use App\Models\TikTokShop;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TikTokShopResource extends Resource
{
    protected static ?string $model = TikTokShop::class;
    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationLabel = 'Shops';
    protected static ?string $navigationGroup = 'TikTok Shop';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Shop Name'),
            Forms\Components\TextInput::make('shop_cipher')->label('Shop Cipher')->required(),
            Forms\Components\TextInput::make('region')->label('Region'),
            Forms\Components\Select::make('status')
                ->options([
                    'connected'    => 'Connected',
                    'disconnected' => 'Disconnected',
                    'expired'      => 'Expired',
                ])
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Shop Name')->searchable(),
                Tables\Columns\TextColumn::make('shop_cipher')->label('Cipher')->limit(20),
                Tables\Columns\TextColumn::make('region')->label('Region'),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'connected',
                        'danger'  => 'expired',
                        'warning' => 'disconnected',
                    ]),
                Tables\Columns\TextColumn::make('access_token_expires_at')
                    ->label('Token Expires')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable()->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'connected'    => 'Connected',
                        'disconnected' => 'Disconnected',
                        'expired'      => 'Expired',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('sync_orders')
                    ->label('Sync Orders')
                    ->icon('heroicon-o-arrow-path')
                    ->action(function (TikTokShop $record) {
                        dispatch(new SyncOrdersJob($record));
                        Notification::make()->title('Sync orders job dispatched.')->success()->send();
                    }),
                Tables\Actions\Action::make('sync_products')
                    ->label('Sync Products')
                    ->icon('heroicon-o-cube')
                    ->action(function (TikTokShop $record) {
                        dispatch(new SyncProductsJob($record));
                        Notification::make()->title('Sync products job dispatched.')->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListTikTokShops::route('/'),
            'create' => Pages\CreateTikTokShop::route('/create'),
            'edit'   => Pages\EditTikTokShop::route('/{record}/edit'),
        ];
    }
}
