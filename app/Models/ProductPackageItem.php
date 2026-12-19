<?php

namespace App\Models;

use App\Services\PackageCompositionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPackageItem extends Model
{
    protected $fillable = ['package_product_id', 'component_product_id', 'consumption', 'sort_order'];

    protected function casts(): array
    {
        return ['consumption' => 'decimal:6', 'sort_order' => 'integer'];
    }

    public function save(array $options = [])
    {
        return $this->getConnection()->transaction(function () use ($options) {
            $service = app(PackageCompositionService::class);
            $service->lockGraph();
            $service->assertEdge($this);

            return parent::save($options);
        }, 3);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'package_product_id');
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'component_product_id');
    }
}
