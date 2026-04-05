<?php

namespace App\Actions\Product;

use App\Actions\BaseAction;

/**
 * Replaces the deprecated "product.updated" event for category changes.
 *
 * @property string merchant example "1029864349"
 * @property string created_at example "Wed Jun 30 2021 12:16:25 GMT+030"
 * @property string event example "product.category.updated"
 * @property array data @see
 *     https://docs.salla.dev/docs/merchent/openapi.json/components/schemas/ProductsWebhookResponse
 */
class CategoryUpdated extends BaseAction
{
    public function handle()
    {
        // Handle product category update
    }
}
