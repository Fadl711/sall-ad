<?php

namespace App\Actions\App;

use App\Actions\BaseAction;
use App\Models\User;
use App\Models\OauthToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * @property string merchant example "1234509876"
 * @property string created_at example "Wed Jun 30 2021 14:32:33 GMT+0300"
 * @property string event example "app.installed"
 * @property array data
 */
class Installed extends BaseAction
{
    public function handle()
    {
        Log::info("🚀 App installed! Checking for access token in data...", [
            'has_data' => !empty($this->data),
            'has_access_token' => isset($this->data['access_token']),
            'data_keys' => is_array($this->data) ? array_keys($this->data) : 'not_array',
        ]);

        // Try to save token directly if present in the data
        if (isset($this->data['access_token'])) {
            try {
                $authorize = StoreAuthorize::make()->setRequest($this->request);
                $authorize->handle();
                Log::info("✅ Token saved successfully via Installed hook!");
            } catch (\Exception $e) {
                Log::error("❌ Failed to save token in Installed: " . $e->getMessage());
            }
        } else {
            Log::info("ℹ️ No access_token in app.installed data. Token will arrive via app.store.authorize event.");
        }
    }
}
