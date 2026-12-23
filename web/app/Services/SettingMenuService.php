<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use App\Models\SettingMenu;
use App\Enums\Status;
use App\Libraries\QueryExceptionLibrary;
use App\Services\Platform\SubscriptionEntitlementService;
use App\Support\Tenancy\TenantContext;

class SettingMenuService
{
    /**
     * @throws Exception
     */
    public function list()
    {
        try {
            $menus = SettingMenu::where('status', Status::ACTIVE)->orderBy('priority', 'desc')->get();
            $tenant = app(TenantContext::class)->current();
            if (!$tenant) {
                return $menus;
            }

            $entitlements = app(SubscriptionEntitlementService::class)->features($tenant);
            $platformOnlyMenus = ['license', 'currency', 'currencies', 'language', 'languages'];
            $menus = $menus->reject(fn ($menu) => in_array(strtolower(trim((string) $menu->url, '/')), $platformOnlyMenus, true))->values();

            $featureMap = [
                'branch' => 'branches', 'branches' => 'branches',
                'analytics' => 'analytics', 'analytic' => 'analytics',
                'ai-agent' => 'ai_tools', 'ai_agent' => 'ai_tools',
                'kiosk-machine' => 'kiosk', 'kiosk-machines' => 'kiosk', 'kiosk_machine' => 'kiosk',
            ];

            return $menus->reject(function ($menu) use ($featureMap, $entitlements) {
                $feature = $featureMap[$menu->url] ?? null;
                return $feature !== null && !($entitlements[$feature]['enabled'] ?? false);
            })->values();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
