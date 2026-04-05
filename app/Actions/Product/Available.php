<?php

namespace App\Actions\Product;

use App\Actions\BaseAction;

/**
 * @deprecated Use "product.status.updated" (StatusUpdated) instead.
 *
 * @property string merchant example "1029864349"
 * @property string created_at example "Wed Jun 30 2021 12:16:25 GMT+030"
 * @property string event example "product.available"
 * @property array data @see
 *     https://docs.salla.dev/docs/merchent/openapi.json/components/schemas/ProductsWebhookResponse
 */
class Available extends BaseAction
{
    public function handle()
    {
        // DEPRECATED: Use StatusUpdated (product.status.updated) instead.
    }
}
