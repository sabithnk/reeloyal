<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Customer\CampaignProductResource;
use App\Services\CampaignService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class CampaignProductController extends Controller
{
    protected $campaignService;

    public function __construct(CampaignService $campaignService)
    {
        $this->campaignService = $campaignService;
    }

    /**
     * Get all products for a campaign
     */
    public function getProducts(string $campaignId): AnonymousResourceCollection
    {
        $products = $this->campaignService->getCampaignProducts($campaignId);
        return CampaignProductResource::collection($products);
    }

    /**
     * Add product to campaign
     */
    public function addProduct(Request $request, string $campaignId): CampaignProductResource
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
        ]);

        $product = $this->campaignService->addProductToCampaign($campaignId, $validated);
        return new CampaignProductResource($product);
    }

    /**
     * Update campaign product
     */
    public function updateProduct(Request $request, string $campaignId, string $productId): CampaignProductResource
    {
        $validated = $request->validate([
            'quantity' => 'sometimes|integer|min:1',
            'price' => 'sometimes|numeric|min:0',
        ]);

        $product = $this->campaignService->updateCampaignProduct($campaignId, $productId, $validated);
        return new CampaignProductResource($product);
    }

    /**
     * Remove product from campaign
     */
    public function removeProduct(string $campaignId, string $productId): JsonResponse
    {
        $result = $this->campaignService->removeProductFromCampaign($campaignId, $productId);
        return response()->json(['success' => $result]);
    }
} 