<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $supplierIds = Arr::pull($data, 'supplier_ids', []);

            $product = Product::create($data);

            if ($supplierIds !== []) {
                $product->suppliers()->sync($supplierIds);
            }

            $this->bumpIndexCacheVersion();

            return $product->load(['category', 'suppliers']);
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $supplierIds = array_key_exists('supplier_ids', $data)
                ? Arr::pull($data, 'supplier_ids')
                : null;

            $product->update($data);

            if ($supplierIds !== null) {
                $product->suppliers()->sync($supplierIds);
            }

            $this->bumpIndexCacheVersion();

            return $product->load(['category', 'suppliers']);
        });
    }

    public function delete(Product $product): void
    {
        $product->delete();

        $this->bumpIndexCacheVersion();
    }

    private function bumpIndexCacheVersion(): void
    {
        Cache::put('products.index.version', now()->timestamp, 3600);
    }
}
