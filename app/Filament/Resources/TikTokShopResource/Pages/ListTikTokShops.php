<?php

namespace App\Filament\Resources\TikTokShopResource\Pages;

use App\Filament\Resources\TikTokShopResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTikTokShops extends ListRecords
{
    protected static string $resource = TikTokShopResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('connect_shop')
                ->label('Connect New Shop')
                ->url(route('tiktok.authorize'))
                ->icon('heroicon-o-plus-circle'),
            Actions\CreateAction::make(),
        ];
    }
}
