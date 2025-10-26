<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\BusinessProductService;
use App\Http\Requests\Business\Product\CreateProductRequest;
use App\Http\Requests\Business\Product\UpdateProductRequest;
use App\Http\Requests\Business\Product\UpdateInventoryRequest;
use App\Http\Requests\Business\Product\UpdatePricingRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BusinessProductController extends Controller
{
    protected $productService;

    public function __construct(BusinessProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * Get all products
     */
    public function index(Request $request): JsonResponse
    {
        $products = $this->productService->getProducts(
            $request->user()->business_id,
            $request->all()
        );

        return $this->successResponse(
            ProductResource::collection($products)
        );
    }

    /**
     * Create new product
     */
    public function store(CreateProductRequest $request): JsonResponse
    {
        $product = $this->productService->createProduct(
            $request->user()->business_id,
            $request->validated()
        );

        return $this->successResponse(
            new ProductResource($product),
            'Product created successfully'
        );
    }

    /**
     * Get product details
     */
    public function show(Request $request, int $productId): JsonResponse
    {
        $product = $this->productService->getProduct(
            $request->user()->business_id,
            $productId
        );

        if (!$product) {
            return $this->errorResponse('Product not found', 404);
        }

        return $this->successResponse(
            new ProductResource($product)
        );
    }

    /**
     * Update product
     */
    public function update(UpdateProductRequest $request, int $productId): JsonResponse
    {
        $product = $this->productService->updateProduct(
            $request->user()->business_id,
            $productId,
            $request->validated()
        );

        if (!$product) {
            return $this->errorResponse('Product not found', 404);
        }

        return $this->successResponse(
            new ProductResource($product),
            'Product updated successfully'
        );
    }

    /**
     * Delete product
     */
    public function destroy(Request $request, int $productId): JsonResponse
    {
        $result = $this->productService->deleteProduct(
            $request->user()->business_id,
            $productId
        );

        if (!$result['success']) {
            return $this->errorResponse($result['message']);
        }

        return $this->successResponse(
            null,
            'Product deleted successfully'
        );
    }

    /**
     * Update product inventory
     */
    public function updateInventory(UpdateInventoryRequest $request, int $productId): JsonResponse
    {
        $product = $this->productService->updateInventory(
            $request->user()->business_id,
            $productId,
            $request->validated()
        );

        if (!$product) {
            return $this->errorResponse('Product not found', 404);
        }

        return $this->successResponse(
            new ProductResource($product),
            'Inventory updated successfully'
        );
    }

    /**
     * Update product pricing
     */
    public function updatePricing(UpdatePricingRequest $request, int $productId): JsonResponse
    {
        $product = $this->productService->updatePricing(
            $request->user()->business_id,
            $productId,
            $request->validated()
        );

        if (!$product) {
            return $this->errorResponse('Product not found', 404);
        }

        return $this->successResponse(
            new ProductResource($product),
            'Pricing updated successfully'
        );
    }

    /**
     * Get product categories
     */
    public function categories(Request $request): JsonResponse
    {
        $categories = $this->productService->getCategories(
            $request->user()->business_id
        );

        return $this->successResponse($categories);
    }

    /**
     * Create product category
     */
    public function createCategory(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:product_categories,id',
        ]);

        $category = $this->productService->createCategory(
            $request->user()->business_id,
            $request->all()
        );

        return $this->successResponse(
            $category,
            'Category created successfully'
        );
    }

    /**
     * Update product category
     */
    public function updateCategory(Request $request, int $categoryId): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:product_categories,id',
        ]);

        $category = $this->productService->updateCategory(
            $request->user()->business_id,
            $categoryId,
            $request->all()
        );

        if (!$category) {
            return $this->errorResponse('Category not found', 404);
        }

        return $this->successResponse(
            $category,
            'Category updated successfully'
        );
    }

    /**
     * Delete product category
     */
    public function deleteCategory(Request $request, int $categoryId): JsonResponse
    {
        $result = $this->productService->deleteCategory(
            $request->user()->business_id,
            $categoryId
        );

        if (!$result['success']) {
            return $this->errorResponse($result['message']);
        }

        return $this->successResponse(
            null,
            'Category deleted successfully'
        );
    }

    /**
     * Get product variants
     */
    public function variants(Request $request, int $productId): JsonResponse
    {
        $variants = $this->productService->getVariants(
            $request->user()->business_id,
            $productId
        );

        return $this->successResponse($variants);
    }

    /**
     * Create product variant
     */
    public function createVariant(Request $request, int $productId): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:50|unique:product_variants,sku',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'attributes' => 'required|array',
            'attributes.*.name' => 'required|string',
            'attributes.*.value' => 'required|string',
        ]);

        $variant = $this->productService->createVariant(
            $request->user()->business_id,
            $productId,
            $request->all()
        );

        return $this->successResponse(
            $variant,
            'Variant created successfully'
        );
    }

    /**
     * Update product variant
     */
    public function updateVariant(Request $request, int $productId, int $variantId): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:50|unique:product_variants,sku,' . $variantId,
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'attributes' => 'required|array',
            'attributes.*.name' => 'required|string',
            'attributes.*.value' => 'required|string',
        ]);

        $variant = $this->productService->updateVariant(
            $request->user()->business_id,
            $productId,
            $variantId,
            $request->all()
        );

        if (!$variant) {
            return $this->errorResponse('Variant not found', 404);
        }

        return $this->successResponse(
            $variant,
            'Variant updated successfully'
        );
    }

    /**
     * Delete product variant
     */
    public function deleteVariant(Request $request, int $productId, int $variantId): JsonResponse
    {
        $result = $this->productService->deleteVariant(
            $request->user()->business_id,
            $productId,
            $variantId
        );

        if (!$result['success']) {
            return $this->errorResponse($result['message']);
        }

        return $this->successResponse(
            null,
            'Variant deleted successfully'
        );
    }
} 