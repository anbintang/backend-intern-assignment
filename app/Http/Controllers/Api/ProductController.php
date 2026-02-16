<?php

namespace App\Http\Controllers\Api;

use App\Models\Product;
use App\Traits\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ProductStoreRequest;
use App\Http\Requests\Api\ProductUpdateRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', 10);

        $query = Product::query();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $products = $query->latest()->paginate($perPage);

        return $this->ok([
            'items' => ProductResource::collection($products),
            'meta' => [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'last_page' => $products->lastPage(),
            ],
        ], 'Products fetched.');
    }

    public function show(Product $product)
    {
        return $this->ok(new ProductResource($product), 'Product fetched.');
    }

    public function store(ProductStoreRequest $request)
    {
        $payload = $request->validated();

        $product = Product::create($payload);

        return $this->ok(new ProductResource($product), 'Product created.', 201);
    }

    public function update(ProductUpdateRequest $request, Product $product)
    {
        $product->update($request->validated());

        return $this->ok(new ProductResource($product->fresh()), 'Product updated.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return $this->ok(true, 'Product deleted.');
    }
}