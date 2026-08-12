<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $categoryId = $request->filled('category_id')
            ? (int) $request->input('category_id')
            : null;

        $minPrice = $request->filled('min_price')
            ? (float) $request->input('min_price')
            : null;

        $maxPrice = $request->filled('max_price')
            ? (float) $request->input('max_price')
            : null;

        $stockLevel = $request->filled('stock_level')
            ? $request->string('stock_level')->toString()
            : null;

        $size = min(max($request->integer('size', 15), 1), 100);
        $page = max($request->integer('page', 0), 0);
        $offset = $page * $size;
        $version = Cache::get('products.index.version', 0);

        $cacheKey = sprintf(
            'products.index.%s',
            md5(json_encode([
                'version' => $version,
                'category_id' => $categoryId,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'stock_level' => $stockLevel,
                'size' => $size,
                'page' => $page,
            ], JSON_THROW_ON_ERROR))
        );

        $payload = Cache::remember($cacheKey, 30, function () use ($categoryId, $minPrice, $maxPrice, $stockLevel, $size, $page, $offset): array {
            $query = Product::query()
                ->with(['category', 'suppliers'])
                ->category($categoryId)
                ->priceBetween($minPrice, $maxPrice)
                ->stockLevel($stockLevel);

            $total = (clone $query)->count();

            $products = $query
                ->skip($offset)
                ->take($size)
                ->get();

            return [
                'data' => ProductResource::collection($products)->resolve(),
                'meta' => [
                    'total' => $total,
                    'size' => $size,
                    'page' => $page,
                    'next_offset' => $offset + $products->count(),
                    'previous_page' => max($page - 1, 0),
                ],
            ];
        });

        return ApiResponse::success($payload);
    }

    public function store(StoreProductRequest $request, ProductService $service): JsonResponse
    {
        return ApiResponse::success(
            ProductResource::make($service->create($request->validated()))->resolve(),
            'Product created',
            201
        );
    }

    public function show(Product $product): JsonResponse
    {
        return ApiResponse::success(
            ProductResource::make($product->load(['category', 'suppliers']))->resolve(),
            'Product retrieved'
        );
    }

    public function update(UpdateProductRequest $request, Product $product, ProductService $service): JsonResponse
    {
        return ApiResponse::success(
            ProductResource::make($service->update($product, $request->validated()))->resolve(),
            'Product updated'
        );
    }

    public function destroy(Product $product, ProductService $service)
    {
        $service->delete($product);

        return ApiResponse::noContent('Product deleted');
    }
}
