<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\Concerns\LogsFilamentCreateDebug;
use App\Filament\Resources\ProductResource;
use App\Filament\Support\ProductCatalogEditor;
use App\Filament\Support\ProductPackageEditor;
use App\Models\Product;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateProduct extends CreateRecord
{
    use LogsFilamentCreateDebug;

    protected static string $resource = ProductResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function handleRecordCreation(array $data): Model
    {
        $product = new Product($data);
        $product->priceChangeSource = 'manual';
        $product->save();
        ProductCatalogEditor::sync($product, $this->form->getRawState());
        ProductPackageEditor::sync($product, $this->form->getRawState());

        return $product;
    }

    protected function afterCreate(): void
    {
        ProductResource::syncFeaturedImage(
            $this->record,
            data_get($this->form->getRawState(), 'featured_media_id'),
        );
        ProductResource::syncMediaLibraryCollection(
            $this->record,
            'gallery',
            data_get($this->form->getRawState(), 'gallery_media_ids', []),
        );
        ProductResource::syncRelatedProducts(
            $this->record,
            data_get($this->form->getRawState(), 'related_products', []),
        );
    }

    protected function getRedirectUrl(): string
    {
        return ProductResource::getUrl('index');
    }
}
