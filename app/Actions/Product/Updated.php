<?php

namespace App\Actions\Product;

use App\Actions\BaseAction;

/**
 * @deprecated Use the new granular webhook events instead:
 *   - product.price.updated    → PriceUpdated
 *   - product.status.updated   → StatusUpdated
 *   - product.image.updated    → ImageUpdated
 *   - product.category.updated → CategoryUpdated
 *   - product.brand.updated    → BrandUpdated
 *   - product.tags.updated     → TagsUpdated
 *
 * @property string merchant example "1029864349"
 * @property string created_at example "Wed Jun 30 2021 12:16:25 GMT+030"
 * @property string event example "product.updated"
 * @property array data @see
 *     https://docs.salla.dev/docs/merchent/openapi.json/components/schemas/ProductsWebhookResponse
 */
class Updated extends BaseAction
{
    public function handle()
    {
        // DEPRECATED: This event is being phased out by Salla.
        // Logic should be migrated to the new granular event handlers.
    }
}
