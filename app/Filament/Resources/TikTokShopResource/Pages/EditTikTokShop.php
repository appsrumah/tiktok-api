<?php

namespace App\Filament\Resources\TikTokShopResource\Pages;

use App\Filament\Resources\TikTokShopResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTikTokShop extends EditRecord
{
    protected static string $resource = TikTokShopResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
