<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\ProductAttribute;
use App\Models\BulkProductUpload;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BusinessProductService
{
    /**
     * Get products
     */
    public function getProducts(int $businessId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = Product::where('business_id', $businessId)
            ->with(['category', 'variants', 'attributes']);

        if (isset($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('description', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('sku', 'like', '%' . $filters['search'] . '%');
            });
        }

        if (isset($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        if (isset($filters['in_stock'])) {
            $query->where('stock', '>', 0);
        }

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Create product
     */
    public function createProduct(int $businessId, array $data): Product
    {
        DB::beginTransaction();

        try {
            // Handle image upload
            if (isset($data['image'])) {
                $data['image'] = $this->uploadImage($data['image']);
            }

            // Create product
            $product = Product::create([
                'business_id' => $businessId,
                'name' => $data['name'],
                'description' => $data['description'],
                'sku' => $data['sku'],
                'category_id' => $data['category_id'],
                'price' => $data['price'],
                'stock' => $data['stock'],
                'image' => $data['image'] ?? null,
                'status' => $data['status'] ?? 'active',
            ]);

            // Create attributes
            if (isset($data['attributes'])) {
                foreach ($data['attributes'] as $attribute) {
                    ProductAttribute::create([
                        'product_id' => $product->id,
                        'name' => $attribute['name'],
                        'value' => $attribute['value'],
                    ]);
                }
            }

            // Create variants
            if (isset($data['variants'])) {
                foreach ($data['variants'] as $variant) {
                    ProductVariant::create([
                        'product_id' => $product->id,
                        'name' => $variant['name'],
                        'sku' => $variant['sku'],
                        'price' => $variant['price'],
                        'stock' => $variant['stock'],
                        'attributes' => $variant['attributes'],
                    ]);
                }
            }

            DB::commit();
            return $product->load(['category', 'variants', 'attributes']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get product
     */
    public function getProduct(int $businessId, int $productId): ?Product
    {
        return Product::where('business_id', $businessId)
            ->where('id', $productId)
            ->with(['category', 'variants', 'attributes'])
            ->first();
    }

    /**
     * Update product
     */
    public function updateProduct(int $businessId, int $productId, array $data): ?Product
    {
        $product = Product::where('business_id', $businessId)
            ->where('id', $productId)
            ->first();

        if (!$product) {
            return null;
        }

        DB::beginTransaction();

        try {
            // Handle image upload
            if (isset($data['image'])) {
                // Delete old image
                if ($product->image) {
                    Storage::delete($product->image);
                }
                $data['image'] = $this->uploadImage($data['image']);
            }

            $product->update(array_filter($data, function ($value) {
                return $value !== null;
            }));

            // Update attributes
            if (isset($data['attributes'])) {
                $product->attributes()->delete();
                foreach ($data['attributes'] as $attribute) {
                    ProductAttribute::create([
                        'product_id' => $product->id,
                        'name' => $attribute['name'],
                        'value' => $attribute['value'],
                    ]);
                }
            }

            DB::commit();
            return $product->fresh(['category', 'variants', 'attributes']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete product
     */
    public function deleteProduct(int $businessId, int $productId): array
    {
        $product = Product::where('business_id', $businessId)
            ->where('id', $productId)
            ->first();

        if (!$product) {
            return [
                'success' => false,
                'message' => 'Product not found',
            ];
        }

        // Check if product has any active orders
        if ($this->hasActiveOrders($product)) {
            return [
                'success' => false,
                'message' => 'Cannot delete product with active orders',
            ];
        }

        DB::beginTransaction();

        try {
            // Delete product image
            if ($product->image) {
                Storage::delete($product->image);
            }

            // Delete related records
            $product->attributes()->delete();
            $product->variants()->delete();
            $product->delete();

            DB::commit();
            return [
                'success' => true,
                'message' => 'Product deleted successfully',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update product inventory
     */
    public function updateInventory(int $businessId, int $productId, array $data): ?Product
    {
        $product = Product::where('business_id', $businessId)
            ->where('id', $productId)
            ->first();

        if (!$product) {
            return null;
        }

        DB::beginTransaction();

        try {
            $product->update([
                'stock' => $data['stock'],
                'low_stock_threshold' => $data['low_stock_threshold'] ?? $product->low_stock_threshold,
            ]);

            // Update variant stock if provided
            if (isset($data['variants'])) {
                foreach ($data['variants'] as $variant) {
                    $product->variants()
                        ->where('id', $variant['id'])
                        ->update(['stock' => $variant['stock']]);
                }
            }

            DB::commit();
            return $product->fresh(['variants']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update product pricing
     */
    public function updatePricing(int $businessId, int $productId, array $data): ?Product
    {
        $product = Product::where('business_id', $businessId)
            ->where('id', $productId)
            ->first();

        if (!$product) {
            return null;
        }

        DB::beginTransaction();

        try {
            $product->update([
                'price' => $data['price'],
                'sale_price' => $data['sale_price'] ?? null,
                'sale_start' => $data['sale_start'] ?? null,
                'sale_end' => $data['sale_end'] ?? null,
            ]);

            // Update variant prices if provided
            if (isset($data['variants'])) {
                foreach ($data['variants'] as $variant) {
                    $product->variants()
                        ->where('id', $variant['id'])
                        ->update(['price' => $variant['price']]);
                }
            }

            DB::commit();
            return $product->fresh(['variants']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get product categories
     */
    public function getCategories(int $businessId): \Illuminate\Database\Eloquent\Collection
    {
        return ProductCategory::where('business_id', $businessId)
            ->with('children')
            ->get();
    }

    /**
     * Create product category
     */
    public function createCategory(int $businessId, array $data): ProductCategory
    {
        return ProductCategory::create([
            'business_id' => $businessId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
        ]);
    }

    /**
     * Update product category
     */
    public function updateCategory(int $businessId, int $categoryId, array $data): ?ProductCategory
    {
        $category = ProductCategory::where('business_id', $businessId)
            ->where('id', $categoryId)
            ->first();

        if (!$category) {
            return null;
        }

        $category->update(array_filter($data, function ($value) {
            return $value !== null;
        }));

        return $category;
    }

    /**
     * Delete product category
     */
    public function deleteCategory(int $businessId, int $categoryId): array
    {
        $category = ProductCategory::where('business_id', $businessId)
            ->where('id', $categoryId)
            ->first();

        if (!$category) {
            return [
                'success' => false,
                'message' => 'Category not found',
            ];
        }

        // Check if category has products
        if ($category->products()->exists()) {
            return [
                'success' => false,
                'message' => 'Cannot delete category with products',
            ];
        }

        // Check if category has children
        if ($category->children()->exists()) {
            return [
                'success' => false,
                'message' => 'Cannot delete category with subcategories',
            ];
        }

        $category->delete();

        return [
            'success' => true,
            'message' => 'Category deleted successfully',
        ];
    }

    /**
     * Get product variants
     */
    public function getVariants(int $businessId, int $productId): \Illuminate\Database\Eloquent\Collection
    {
        return ProductVariant::whereHas('product', function ($query) use ($businessId) {
            $query->where('business_id', $businessId);
        })
            ->where('product_id', $productId)
            ->get();
    }

    /**
     * Create product variant
     */
    public function createVariant(int $businessId, int $productId, array $data): ProductVariant
    {
        $product = Product::where('business_id', $businessId)
            ->where('id', $productId)
            ->firstOrFail();

        return ProductVariant::create([
            'product_id' => $product->id,
            'name' => $data['name'],
            'sku' => $data['sku'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'attributes' => $data['attributes'],
        ]);
    }

    /**
     * Update product variant
     */
    public function updateVariant(int $businessId, int $productId, int $variantId, array $data): ?ProductVariant
    {
        $variant = ProductVariant::whereHas('product', function ($query) use ($businessId) {
            $query->where('business_id', $businessId);
        })
            ->where('product_id', $productId)
            ->where('id', $variantId)
            ->first();

        if (!$variant) {
            return null;
        }

        $variant->update(array_filter($data, function ($value) {
            return $value !== null;
        }));

        return $variant;
    }

    /**
     * Delete product variant
     */
    public function deleteVariant(int $businessId, int $productId, int $variantId): array
    {
        $variant = ProductVariant::whereHas('product', function ($query) use ($businessId) {
            $query->where('business_id', $businessId);
        })
            ->where('product_id', $productId)
            ->where('id', $variantId)
            ->first();

        if (!$variant) {
            return [
                'success' => false,
                'message' => 'Variant not found',
            ];
        }

        // Check if variant has any active orders
        if ($this->hasActiveOrders($variant)) {
            return [
                'success' => false,
                'message' => 'Cannot delete variant with active orders',
            ];
        }

        $variant->delete();

        return [
            'success' => true,
            'message' => 'Variant deleted successfully',
        ];
    }

    /**
     * Upload product image
     */
    private function uploadImage($image): string
    {
        $path = $image->store('products', 'public');
        return $path;
    }

    /**
     * Check if product/variant has active orders
     */
    private function hasActiveOrders($model): bool
    {
        // TODO: Implement check for active orders
        return false;
    }

    /**
     * Process bulk product upload via CSV
     */
    public function processBulkUpload(int $businessId, $file): array
    {
        if (!$file || !$file->isValid()) {
            throw new \InvalidArgumentException('Invalid file upload');
        }

        if ($file->getSize() > 5 * 1024 * 1024) { // 5MB limit
            throw new \InvalidArgumentException('File size exceeds 5MB limit');
        }

        $csv = array_map('str_getcsv', file($file->getPathname()));
        $headers = array_map('strtolower', array_shift($csv));

        if (count($csv) > 1000) { // 1000 products limit
            throw new \InvalidArgumentException('CSV contains more than 1000 products');
        }

        $errors = [];
        $successCount = 0;
        $rowNumber = 2; // Start from 2 to account for header row

        DB::beginTransaction();

        try {
            foreach ($csv as $row) {
                $data = array_combine($headers, $row);
                
                try {
                    $this->validateProductData($data);
                    $this->createProduct($businessId, $data);
                    $successCount++;
                } catch (\Exception $e) {
                    $errors[] = [
                        'row' => $rowNumber,
                        'error' => $e->getMessage()
                    ];
                }
                
                $rowNumber++;
            }

            DB::commit();

            return [
                'success' => true,
                'total' => count($csv),
                'successful' => $successCount,
                'failed' => count($errors),
                'errors' => $errors
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Validate product data from CSV
     */
    protected function validateProductData(array $data): void
    {
        $validator = \Validator::make($data, [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'sku' => 'required|string|max:50',
            'stock' => 'nullable|integer|min:0',
            'category_id' => 'required|exists:product_categories,id',
            'status' => 'required|in:active,inactive,draft'
        ]);

        if ($validator->fails()) {
            throw new \InvalidArgumentException($validator->errors()->first());
        }
    }

    /**
     * Get bulk upload history
     */
    public function getBulkUploadHistory(int $businessId): \Illuminate\Pagination\LengthAwarePaginator
    {
        return BulkProductUpload::where('business_id', $businessId)
            ->orderBy('created_at', 'desc')
            ->paginate(15);
    }

    /**
     * Get bulk upload error report
     */
    public function getBulkUploadErrors(int $uploadId): array
    {
        $upload = BulkProductUpload::findOrFail($uploadId);
        return $upload->errors ?? [];
    }

    /**
     * Download CSV template
     */
    public function downloadTemplate(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $headers = [
            'name',
            'description',
            'price',
            'sku',
            'stock',
            'category_id',
            'status'
        ];

        $callback = function() use ($headers) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="product_upload_template.csv"'
        ]);
    }
} 