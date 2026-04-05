<?php

namespace App\Http\Controllers;

use App\Http\Requests\WebhookRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WebhookController extends Controller
{
    public function __invoke(WebhookRequest $request)
    {
        $eventName = $request->get('event');
        $event = explode('.', $eventName);
        $component = $event[0];
        $action = Str::camel(Str::replace('.', '_', Str::after($eventName, $component.'.')));

        $classOfAction = sprintf('\\App\\Actions\\%s\\%s', ucfirst($component), ucfirst($action));

        Log::info('🔔 Webhook received', [
            'event'     => $eventName,
            'component' => $component,
            'action'    => $action,
            'class'     => $classOfAction,
            'exists'    => class_exists($classOfAction),
            'data'      => $request->get('data'),
        ]);

        if (!class_exists($classOfAction)) {
            Log::warning("⚠️ No handler class found: {$classOfAction}");
            return response('Ok, but without process');
        }

        $classOfAction::make()->setRequest($request)->handle();

        Log::info("✅ Webhook handled by {$classOfAction}");

        return response('🎉');
    }
}
