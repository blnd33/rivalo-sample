<?php

namespace App\Http\Resources;

use App\Models\Seller;
use App\Services\StoreService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public shop shape. Contact details, commission, subscription, agreement and balance are never
 * included. Shops that deliver their own orders show how they hand them over (D22).
 *
 * @mixin Seller
 */
class SellerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'bio' => $this->bio(),
            'logo_url' => $this->logoUrl(),
            'cover_url' => $this->coverUrl(),
            'product_count' => $this->whenCounted('products'),
            'delivers_own_orders' => $this->deliversOwnOrders(),
            'handover' => $this->deliversOwnOrders() ? StoreService::shopSummary($this->resource) : null,
            'is_sample_data' => $this->is_sample_data,
        ];
    }
}
