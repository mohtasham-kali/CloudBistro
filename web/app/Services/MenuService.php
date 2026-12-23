<?php

namespace App\Services;

use Exception;
use App\Models\Menu;
use App\Services\Platform\SubscriptionEntitlementService;
use App\Support\Tenancy\TenantContext;
use App\Libraries\AppLibrary;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use App\Libraries\QueryExceptionLibrary;
use Spatie\Permission\Models\Permission;

class MenuService
{
    /**
     * @throws Exception
     */
    public function menu(Role $role) : array
    {
        try {
            $menus           = Menu::get()->toArray();
            $permissions     = Permission::get();
            $rolePermissions = Permission::join(
                "role_has_permissions",
                "role_has_permissions.permission_id",
                "=",
                "permissions.id"
            )->where("role_has_permissions.role_id", $role->id)->get()->pluck('name', 'id');
            $permissions     = AppLibrary::permissionWithAccess($permissions, $rolePermissions);
            $permissions     = AppLibrary::pluck($permissions, 'obj', 'url');
            $menus = AppLibrary::numericToAssociativeArrayBuilder(AppLibrary::menu($menus, $permissions));
            $tenant = app(TenantContext::class)->current();
            if ($tenant) {
                $menus = $this->filterByEntitlements($menus, app(SubscriptionEntitlementService::class)->features($tenant));
            }

            return $menus;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function filterByEntitlements(array $menus, array $entitlements): array
    {
        $featureByMenu = [
            'dashboard' => 'analytics',
            'dining-tables' => 'branches',
            'pos' => 'pos',
            'pos-orders' => 'pos',
            'online-orders' => 'online_orders',
            'table-orders' => 'branches',
            'kitchen-display-system' => 'kiosk',
            'order-status-screen' => 'kiosk',
            'delivery-boys' => 'delivery',
            'sales-report' => 'analytics',
            'items-report' => 'analytics',
            'credit-balance-report' => 'analytics',
        ];

        $filtered = [];
        foreach ($menus as $menu) {
            if (!is_array($menu)) {
                continue;
            }

            if (isset($menu['children']) && is_array($menu['children'])) {
                $menu['children'] = $this->filterByEntitlements($menu['children'], $entitlements);
                if (($menu['url'] ?? null) === '#' && $menu['children'] === []) {
                    continue;
                }
            }

            $feature = $featureByMenu[$menu['url'] ?? ''] ?? null;
            if ($feature !== null && !($entitlements[$feature]['enabled'] ?? false)) {
                continue;
            }

            $filtered[] = $menu;
        }

        return $filtered;
    }

}
