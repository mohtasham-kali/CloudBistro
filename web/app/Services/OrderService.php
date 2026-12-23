<?php

namespace App\Services;

use Exception;
use Carbon\Carbon;
use App\Models\Tax;
use App\Models\Item;
use App\Models\ItemExtra;
use App\Models\ItemAddon;
use App\Models\ItemVariation;
use App\Models\User;
use App\Models\Order;
use App\Support\Tenancy\TenantContext;
use App\Enums\TaxType;
use App\Enums\DiscountType;
use App\Enums\Status;
use App\Models\Address;
use App\Models\Branch;
use App\Models\Coupon;
use App\Models\DiningTable;
use App\Enums\OrderType;
use App\Models\OrderItem;
use App\Enums\OrderStatus;
use App\Models\OrderCoupon;
use App\Models\Transaction;
use App\Enums\PaymentStatus;
use App\Events\SendOrderSms;
use App\Models\OrderAddress;
use Illuminate\Http\Request;
use App\Events\SendOrderMail;
use App\Events\SendOrderPush;
use App\Libraries\AppLibrary;
use App\Models\FrontendOrder;
use App\Models\PaymentGateway;
use App\Events\SendOrderGotSms;
use App\Events\SendOrderGotMail;
use App\Events\SendOrderGotPush;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\OrderRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Http\Requests\PaginateRequest;
use App\Http\Requests\PosOrderRequest;
use App\Events\SendOrderDeliveryBoySms;
use App\Events\SendOrderDeliveryBoyMail;
use App\Events\SendOrderDeliveryBoyPush;
use App\Http\Requests\TableOrderRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Http\Requests\OrderStatusRequest;
use App\Http\Requests\PaymentStatusRequest;
use App\Http\Requests\TableOrderTokenRequest;

class OrderService
{
    public object $order;
    protected array $orderFilter = [
        'order_serial_no',
        'user_id',
        'branch_id',
        'total',
        'order_type',
        'order_datetime',
        'payment_method',
        'payment_status',
        'status',
        'delivery_boy_id',
        'source'
    ];

    protected array $exceptFilter = [
        'excepts'
    ];

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_by') ?? 'desc';

            return Order::with('transaction', 'orderItems', 'branch', 'user')->where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->where(function ($query) use ($requests) {
                if (isset($requests['from_date']) && isset($requests['to_date'])) {
                    $first_date = Date('Y-m-d', strtotime($requests['from_date']));
                    $last_date  = Date('Y-m-d', strtotime($requests['to_date']));
                    $query->whereDate('order_datetime', '>=', $first_date)->whereDate(
                        'order_datetime',
                        '<=',
                        $last_date
                    );
                }
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->orderFilter)) {
                        if ($key === "status") {
                            $query->where($key, (int)$request);
                        } else if ($key === 'payment_method') {
                            if ((int)$request > 0) {
                                if ((int)$request === 1) {
                                    $query->where('payment_method', 1)->where('pos_payment_method', null)->whereDoesntHave('transaction');
                                } else {
                                    $paymentGateway = PaymentGateway::findOrFail((int)$request);
                                    $query->whereHas('transaction', function ($q) use ($paymentGateway) {
                                        $q->where('payment_method', $paymentGateway->slug);
                                    });
                                }
                            } else {
                                $query->where('pos_payment_method', abs((int)$request));
                            }
                        } else {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                    }

                    if (in_array($key, $this->exceptFilter)) {
                        $explodes = explode('|', $request);
                        if (is_array($explodes)) {
                            foreach ($explodes as $explode) {
                                $query->where('order_type', '!=', $explode);
                            }
                        }
                    }
                }

                // Add condition for "exceptSource"
                if (isset($requests['exceptSource'])) {
                    $query->where('source', '!=', $requests['exceptSource']);
                }
            })->orderBy($orderColumn, $orderType)->$method(
                $methodValue
            );
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function userOrder(PaginateRequest $request, User $user)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_by') ?? 'desc';

            return Order::with('transaction', 'orderItems', 'branch', 'user')->where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->where('order_type', "!=", OrderType::POS)->where(function ($query) use ($requests, $user) {
                $query->where('user_id', $user->id);
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->orderFilter)) {
                        $query->where($key, 'like', '%' . $request . '%');
                    }
                    if (in_array($key, $this->exceptFilter)) {
                        $explodes = explode('|', $request);
                        if (is_array($explodes)) {
                            foreach ($explodes as $explode) {
                                $query->where('status', '!=', $explode);
                            }
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method(
                $methodValue
            );
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function deliveredOrder(PaginateRequest $request, User $user)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_by') ?? 'desc';

            return Order::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->where('delivery_boy_id', $user->id)->where('order_type', "!=", OrderType::POS)->where(
                function ($query) use ($requests) {
                    foreach ($requests as $key => $request) {
                        if (in_array($key, $this->orderFilter)) {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                        if (in_array($key, $this->exceptFilter)) {
                            $explodes = explode('|', $request);
                            if (is_array($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('status', '!=', $explode);
                                }
                            }
                        }
                    }
                }
            )->orderBy($orderColumn, $orderType)->$method(
                $methodValue
            );
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function deliveryBoyOrder(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_by') ?? 'desc';

            return Order::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->where('order_type', "!=", OrderType::POS)->where('delivery_boy_id', Auth::user()->id)->where(
                function ($query) use ($requests) {
                    foreach ($requests as $key => $request) {
                        if (in_array($key, $this->orderFilter)) {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                        if (in_array($key, $this->exceptFilter)) {
                            $explodes = explode('|', $request);
                            if (is_array($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('status', '!=', $explode);
                                }
                            }
                        }
                    }
                }
            )->orderBy($orderColumn, $orderType)->$method(
                $methodValue
            );
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    private function tenantCheckoutCoupon(?int $couponId): ?Coupon
    {
        if (!$couponId) {
            return null;
        }

        $tenantId = app(TenantContext::class)->requireCurrent()->id;

        return Coupon::query()
            ->where('tenant_id', $tenantId)
            ->findOrFail($couponId);
    }

    private function tenantCheckoutCustomer(int $customerId): User
    {
        $tenantId = app(TenantContext::class)->requireCurrent()->id;

        return User::query()
            ->where('tenant_id', $tenantId)
            ->findOrFail($customerId);
    }

    private function tenantCheckoutDiningTable(int $tableId, int $branchId): DiningTable
    {
        $tenantId = app(TenantContext::class)->requireCurrent()->id;

        return DiningTable::query()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->findOrFail($tableId);
    }

    /**
     * Resolve checkout catalog and branch references only inside the active tenant.
     * Branch ID zero remains the existing unassigned/all-branches sentinel.
     */
    private function tenantCheckoutReferences($requestItems, $orderBranchId = null): array
    {
        $tenantId = app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id;
        $itemIds = collect($requestItems)->pluck('item_id')->map(fn ($id) => (int) $id)->unique()->values();
        if ($itemIds->isEmpty()) {
            abort(422, 'An order must contain at least one item.');
        }

        $items = Item::where('tenant_id', $tenantId)->whereIn('id', $itemIds)->get()->keyBy('id');
        abort_unless($items->count() === $itemIds->count(), 404);

        $normalizeOptionIds = static function ($options, array $keys) {
            if (is_string($options)) {
                $options = json_decode($options, true) ?? [];
            }

            return collect($options ?? [])->map(function ($option) use ($keys) {
                if (is_numeric($option)) {
                    return (int) $option;
                }

                $values = (array) $option;
                foreach ($keys as $key) {
                    if (isset($values[$key]) && is_numeric($values[$key])) {
                        return (int) $values[$key];
                    }
                }

                return null;
            })->filter()->unique()->values();
        };

        foreach ($requestItems as $requestedItem) {
            $itemId = (int) $requestedItem->item_id;
            $quantity = filter_var($requestedItem->quantity ?? null, FILTER_VALIDATE_INT);
            abort_unless($quantity !== false && $quantity > 0 && $quantity <= 100000, 422, 'Invalid item quantity.');

            $variationIds = $normalizeOptionIds($requestedItem->item_variations ?? [], ['id', 'item_variation_id', 'variation_id']);
            if ($variationIds->isNotEmpty()) {
                $variationCount = ItemVariation::query()
                    ->where('tenant_id', $tenantId)
                    ->where('item_id', $itemId)
                    ->whereIn('id', $variationIds)
                    ->count();
                abort_unless($variationCount === $variationIds->count(), 404);
            }

            $extraIds = $normalizeOptionIds($requestedItem->item_extras ?? [], ['id', 'item_extra_id', 'extra_id']);
            if ($extraIds->isNotEmpty()) {
                $extraCount = ItemExtra::query()
                    ->where('tenant_id', $tenantId)
                    ->where('item_id', $itemId)
                    ->whereIn('id', $extraIds)
                    ->count();
                abort_unless($extraCount === $extraIds->count(), 404);
            }
        }

        $taxIds = $items->pluck('tax_id')->filter(fn ($id) => (int) $id > 0)->unique()->values();
        $taxes = Tax::where('tenant_id', $tenantId)->whereIn('id', $taxIds)->get()->keyBy('id');
        abort_unless($taxes->count() === $taxIds->count(), 404);

        $branchIds = collect([$orderBranchId])
            ->merge(collect($requestItems)->pluck('branch_id'))
            ->filter(fn ($id) => (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        if ($branchIds->isNotEmpty()) {
            $ownedBranchCount = Branch::where('tenant_id', $tenantId)->where('status', Status::ACTIVE)->whereIn('id', $branchIds)->count();
            abort_unless($ownedBranchCount === $branchIds->count(), 404);
        }

        $items = $items->keyBy('id');
        $items->load('offer');

        return [$items, $taxes];
    }

    /**
     * Rebuild all monetary values from tenant-owned catalog, modifier, tax,
     * coupon, branch and address records. Client-supplied prices are ignored.
     */
    public function calculateTenantCheckout(
        $requestItems,
        ?int $orderBranchId,
        int $orderType,
        ?int $addressId,
        int $userId,
        ?int $couponId
    ): array {
        $tenantId = app(TenantContext::class)->requireCurrent()->getKey();
        [$items, $taxes] = $this->tenantCheckoutReferences($requestItems, $orderBranchId);

        $normalizeOptionIds = static function ($options, array $keys) {
            if (is_string($options)) {
                $options = json_decode($options, true) ?? [];
            }

            return collect($options ?? [])->map(function ($option) use ($keys) {
                if (is_numeric($option)) {
                    return (int) $option;
                }

                $values = (array) $option;
                foreach ($keys as $key) {
                    if (isset($values[$key]) && is_numeric($values[$key])) {
                        return (int) $values[$key];
                    }
                }

                return null;
            })->filter(fn ($id) => $id !== null)->values();
        };

        $lineItems = [];
        $subtotal = 0.0;
        $totalTax = 0.0;

        foreach ($requestItems as $index => $requestedItem) {
            $itemId = (int) $requestedItem->item_id;
            $quantity = (int) $requestedItem->quantity;
            $item = $items->get($itemId);
            abort_unless($item && (int) $item->status === Status::ACTIVE, 404);

            $originalPrice = AppLibrary::convertAmountFormat($item->price);
            $unitPrice = $originalPrice;
            $activeOffer = $item->offer->first(function ($offer) {
                return (int) $offer->status === Status::ACTIVE
                    && AppLibrary::isBetweenDate($offer->start_date, $offer->end_date);
            });
            if ($activeOffer) {
                $unitPrice = AppLibrary::convertAmountFormat(max(0, (float) $item->price - ((float) $item->price * (float) $activeOffer->amount / 100)));
            }

            $addonParentItemId = isset($requestedItem->addon_parent_item_id)
                ? (int) $requestedItem->addon_parent_item_id
                : null;
            $requestedVariations = $requestedItem->item_variations ?? [];

            if ($addonParentItemId !== null && $addonParentItemId > 0) {
                $parentItem = $items->get($addonParentItemId);
                abort_unless($parentItem && (int) $parentItem->status === Status::ACTIVE, 404);
                $addonConfiguration = ItemAddon::query()
                    ->where('item_id', $addonParentItemId)
                    ->where('addon_item_id', $itemId)
                    ->firstOrFail();
                $configuredVariationIds = json_decode((string) $addonConfiguration->addon_item_variation, true) ?? [];
                $requestedVariations = array_map(
                    fn ($id) => ['id' => (int) $id],
                    $configuredVariationIds
                );
            } elseif (blank($requestedVariations)) {
                // Older customer builds did not include the addon parent ID.
                // Infer it only when an unambiguous addon configuration exists
                // for a parent item that is also present in this same order.
                $addonConfigurations = ItemAddon::query()
                    ->where('addon_item_id', $itemId)
                    ->whereIn('item_id', $items->keys())
                    ->get();

                if ($addonConfigurations->isNotEmpty()) {
                    $variationSets = $addonConfigurations->map(
                        fn ($configuration) => array_values(array_map(
                            'intval',
                            json_decode((string) $configuration->addon_item_variation, true) ?? []
                        ))
                    );
                    $uniqueVariationSets = $variationSets->map(fn ($ids) => json_encode($ids))->unique();
                    abort_unless($uniqueVariationSets->count() === 1, 422, 'Addon configuration is ambiguous.');

                    $configuredVariationIds = $variationSets->first() ?? [];
                    abort_unless(
                        $configuredVariationIds !== [] || (float) ($requestedItem->item_variation_total ?? 0) <= 0,
                        422,
                        'Selected item variations must be refreshed before checkout.'
                    );

                    if ($configuredVariationIds !== []) {
                        $addonParentItemId = (int) $addonConfigurations->first()->item_id;
                        $requestedVariations = array_map(
                            fn ($id) => ['id' => (int) $id],
                            $configuredVariationIds
                        );
                    }
                } elseif ((float) ($requestedItem->item_variation_total ?? 0) > 0) {
                    abort(422, 'Selected item variations must be refreshed before checkout.');
                }
            }

            $variationIds = $normalizeOptionIds($requestedVariations, ['id', 'item_variation_id', 'variation_id']);
            abort_unless($variationIds->count() === $variationIds->unique()->count(), 422, 'Duplicate item variations are not allowed.');
            $variations = ItemVariation::query()
                ->where('tenant_id', $tenantId)
                ->where('item_id', $itemId)
                ->where('status', Status::ACTIVE)
                ->whereIn('id', $variationIds)
                ->with('itemAttribute')
                ->get()
                ->keyBy('id');
            abort_unless($variations->count() === $variationIds->count(), 404);

            $extraOptions = $requestedItem->item_extras ?? [];
            if (blank($extraOptions) && (float) ($requestedItem->item_extra_total ?? 0) > 0) {
                abort(422, 'Selected item extras must be refreshed before checkout.');
            }
            $extraIds = $normalizeOptionIds($extraOptions, ['id', 'item_extra_id', 'extra_id']);
            abort_unless($extraIds->count() === $extraIds->unique()->count(), 422, 'Duplicate item extras are not allowed.');
            $extras = ItemExtra::query()
                ->where('tenant_id', $tenantId)
                ->where('item_id', $itemId)
                ->where('status', Status::ACTIVE)
                ->whereIn('id', $extraIds)
                ->get()
                ->keyBy('id');
            abort_unless($extras->count() === $extraIds->count(), 404);

            $variationTotal = $addonParentItemId !== null && $addonParentItemId > 0
                ? AppLibrary::convertAmountFormat($variations->sum(fn ($variation) => (float) $variation->price))
                : (float) $variations->sum(fn ($variation) => AppLibrary::convertAmountFormat($variation->price));
            $extraTotal = (float) $extras->sum(fn ($extra) => AppLibrary::convertAmountFormat($extra->price));
            $lineTotal = round(($unitPrice + $variationTotal + $extraTotal) * $quantity, 6);

            $variationPayload = $variations->map(fn ($variation) => [
                'id' => $variation->getKey(),
                'item_id' => $variation->item_id,
                'item_attribute_id' => $variation->item_attribute_id,
                'variation_name' => $variation->itemAttribute?->name,
                'name' => $variation->name,
                'price' => (float) $variation->price,
            ])->values()->all();

            $extraPayload = $extras->map(fn ($extra) => [
                'id' => $extra->getKey(),
                'item_id' => $extra->item_id,
                'name' => $extra->name,
                'price' => (float) $extra->price,
            ])->values()->all();

            $tax = $taxes->get($item->tax_id);
            $taxRate = $tax ? (float) $tax->tax_rate : 0.0;
            $taxType = $tax ? (int) $tax->type : TaxType::FIXED;
            $taxPrice = $taxType === TaxType::FIXED
                ? $taxRate
                : round($lineTotal * $taxRate / 100, 6);

            $lineBranchId = isset($requestedItem->branch_id)
                ? (int) $requestedItem->branch_id
                : (int) ($orderBranchId ?? 0);

            $lineItems[] = [
                'branch_id' => $lineBranchId,
                'item_id' => $itemId,
                'quantity' => $quantity,
                'discount' => 0,
                'tax_name' => $tax?->name,
                'tax_rate' => $taxRate,
                'tax_type' => $taxType,
                'tax_amount' => $taxPrice,
                'price' => $unitPrice,
                'item_variations' => json_encode($variationPayload),
                'item_extras' => json_encode($extraPayload),
                'instruction' => is_string($requestedItem->instruction ?? null)
                    ? mb_substr($requestedItem->instruction, 0, 1000)
                    : null,
                'item_variation_total' => $variationTotal,
                'item_extra_total' => $extraTotal,
                'total_price' => $lineTotal,
            ];

            $subtotal += $lineTotal;
            $totalTax += $taxPrice;
        }

        $subtotal = round($subtotal, 6);
        $couponDiscount = 0.0;
        if ($couponId !== null && $couponId > 0) {
            $coupon = Coupon::query()
                ->where('tenant_id', $tenantId)
                ->where('status', Status::ACTIVE)
                ->whereKey($couponId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($coupon->start_date && $coupon->end_date
                && now()->between($coupon->start_date, $coupon->end_date), 422, 'Coupon is not currently active.');
            abort_unless($subtotal >= (float) $coupon->minimum_order, 422, 'Minimum order amount is not met.');

            if ($coupon->limit_per_user !== null && (int) $coupon->limit_per_user > 0) {
                $usedCount = OrderCoupon::query()
                    ->where('tenant_id', $tenantId)
                    ->where('user_id', $userId)
                    ->where('coupon_id', $coupon->getKey())
                    ->count();
                abort_unless($usedCount < (int) $coupon->limit_per_user, 422, 'Coupon usage limit exceeded.');
            }

            if ((int) $coupon->discount_type === DiscountType::FIXED) {
                $couponDiscount = (float) $coupon->discount;
            } elseif ((int) $coupon->discount_type === DiscountType::PERCENTAGE) {
                $couponDiscount = $subtotal * (float) $coupon->discount / 100;
            } else {
                abort(422, 'Coupon discount type is invalid.');
            }

            $couponDiscount = round(max(0, min($couponDiscount, (float) $coupon->maximum_discount, $subtotal)), 6);
        }

        $resolvedBranchId = $orderBranchId;
        if ($resolvedBranchId === null || ($orderType === OrderType::DELIVERY && $resolvedBranchId < 1)) {
            $resolvedBranchId = collect($requestItems)
                ->pluck('branch_id')
                ->map(fn ($id) => (int) $id)
                ->first(fn ($id) => $id > 0) ?? 0;
        }

        $deliveryCharge = 0.0;
        if ($orderType === OrderType::DELIVERY) {
            abort_unless($resolvedBranchId > 0, 422, 'A delivery branch is required.');
            $branch = Branch::query()->where('tenant_id', $tenantId)->where('status', Status::ACTIVE)->findOrFail($resolvedBranchId);
            $address = Address::query()
                ->where('tenant_id', $tenantId)
                ->where('user_id', $userId)
                ->findOrFail($addressId);

            $settings = app(TenantSettings::class)->group('order_setup');
            $basicCharge = max(0, (float) ($settings->get('order_setup_basic_delivery_charge') ?? 0));
            $chargePerKm = max(0, (float) ($settings->get('order_setup_charge_per_kilo') ?? 0));
            $freeDistance = max(0, (float) ($settings->get('order_setup_free_delivery_kilometer') ?? 0));
            $deliveryCharge = $basicCharge;

            if ($chargePerKm > 0) {
                abort_unless(is_numeric($branch->latitude) && is_numeric($branch->longitude)
                    && is_numeric($address->latitude) && is_numeric($address->longitude), 422, 'Delivery distance cannot be calculated for this address.');
                abort_unless(
                    (float) $branch->latitude >= -90 && (float) $branch->latitude <= 90
                    && (float) $address->latitude >= -90 && (float) $address->latitude <= 90
                    && (float) $branch->longitude >= -180 && (float) $branch->longitude <= 180
                    && (float) $address->longitude >= -180 && (float) $address->longitude <= 180,
                    422,
                    'Delivery coordinates are invalid.'
                );

                $lat1 = deg2rad((float) $branch->latitude);
                $lat2 = deg2rad((float) $address->latitude);
                $deltaLat = deg2rad((float) $address->latitude - (float) $branch->latitude);
                $deltaLon = deg2rad((float) $address->longitude - (float) $branch->longitude);
                $a = sin($deltaLat / 2) ** 2
                    + cos($lat1) * cos($lat2) * sin($deltaLon / 2) ** 2;
                $distanceKm = 6371 * 2 * asin(min(1, sqrt($a)));
                $deliveryCharge += max(0, $distanceKm - $freeDistance) * $chargePerKm;
            }

            $deliveryCharge = round($deliveryCharge, 6);
        }

        foreach ($lineItems as &$lineItem) {
            // Preserve the existing order-item response contract: the coupon
            // discount is repeated on each cart line by the mobile client.
            $lineItem['discount'] = $couponDiscount;
        }
        unset($lineItem);

        return [
            'items' => $lineItems,
            'subtotal' => $subtotal,
            'discount' => $couponDiscount,
            'delivery_charge' => $deliveryCharge,
            // Existing product behavior stores tax separately and does not add it
            // to the payable total; keep that contract unchanged.
            'total_tax' => round($totalTax, 6),
            'total' => round(max(0, $subtotal - $couponDiscount + $deliveryCharge), 6),
            'branch_id' => $resolvedBranchId,
        ];
    }

    public function myOrderStore(OrderRequest $request): object
    {
        try {
            DB::transaction(function () use ($request) {
                $tenantId = app(TenantContext::class)->requireCurrent()->getKey();
                $userId = (int) Auth::id();
                $requestItems = json_decode($request->items);
                $pricing = $this->calculateTenantCheckout(
                    $requestItems,
                    $request->branch_id === null ? null : (int) $request->branch_id,
                    (int) $request->order_type,
                    $request->address_id === null ? null : (int) $request->address_id,
                    $userId,
                    $request->coupon_id === null ? null : (int) $request->coupon_id
                );

                $this->order = Order::create(array_merge($request->validated(), [
                    'tenant_id' => $tenantId,
                    'user_id' => $userId,
                    'branch_id' => $pricing['branch_id'],
                    'subtotal' => $pricing['subtotal'],
                    'discount' => $pricing['discount'],
                    'delivery_charge' => $pricing['delivery_charge'],
                    'total' => $pricing['total'],
                    'total_tax' => $pricing['total_tax'],
                    'status' => OrderStatus::PENDING,
                    'order_datetime' => now(),
                    'preparation_time' => app(TenantSettings::class)->group('order_setup')->get('order_setup_food_preparation_time'),
                ]));

                $itemsArray = array_map(function (array $item) use ($tenantId): array {
                    return $item + [
                        'tenant_id' => $tenantId,
                        'order_id' => $this->order->getKey(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }, $pricing['items']);

                OrderItem::insert($itemsArray);

                $this->order->order_serial_no = date('dmy') . $this->order->getKey();
                $this->order->save();

                if ($request->address_id) {
                    $address = Address::query()
                        ->where('tenant_id', $tenantId)
                        ->where('user_id', $userId)
                        ->findOrFail($request->address_id);

                    OrderAddress::create([
                        'order_id' => $this->order->getKey(),
                        'user_id' => $userId,
                        'label' => $address->label,
                        'address' => $address->address,
                        'apartment' => $address->apartment,
                        'latitude' => $address->latitude,
                        'longitude' => $address->longitude,
                    ]);
                }

                if ((int) ($request->coupon_id ?? 0) > 0) {
                    OrderCoupon::create([
                        'order_id' => $this->order->getKey(),
                        'coupon_id' => (int) $request->coupon_id,
                        'user_id' => $userId,
                        'discount' => $pricing['discount'],
                    ]);
                }

                $eventInfo = [
                    'tenant_id' => $tenantId,
                    'order_id' => $this->order->getKey(),
                    'status' => $this->order->status,
                ];
                SendOrderMail::dispatch($eventInfo);
                SendOrderSms::dispatch($eventInfo);
                SendOrderPush::dispatch($eventInfo);
            });

            return $this->order;
        } catch (HttpException $exception) {
            throw $exception;
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::warning('Customer checkout failed', ['exception' => get_class($exception)]);
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function posOrderStore(PosOrderRequest $request): object
    {
        try {
            DB::transaction(function () use ($request) {
                $tenantId = app(TenantContext::class)->requireCurrent()->getKey();
                $customer = $this->tenantCheckoutCustomer((int) $request->customer_id);
                if ((int) $request->order_type === OrderType::DINING_TABLE) {
                    $this->tenantCheckoutDiningTable((int) $request->dining_table_id, (int) $request->branch_id);
                }

                $requestItems = json_decode($request->items);
                $pricing = $this->calculateTenantCheckout(
                    $requestItems,
                    (int) $request->branch_id,
                    (int) $request->order_type,
                    $request->address_id === null ? null : (int) $request->address_id,
                    (int) $customer->getKey(),
                    $request->coupon_id === null ? null : (int) $request->coupon_id
                );

                if ((int) $request->pos_payment_method === \App\Enums\PosPaymentMethod::CASH) {
                    abort_unless((float) $request->pos_received_amount >= $pricing['total'], 422, 'Received amount cannot be less than the server-calculated total.');
                }

                $this->order = Order::create(array_merge($request->validated(), [
                    'tenant_id' => $tenantId,
                    'user_id' => $customer->getKey(),
                    'branch_id' => $pricing['branch_id'],
                    'subtotal' => $pricing['subtotal'],
                    'discount' => $pricing['discount'],
                    'delivery_charge' => $pricing['delivery_charge'],
                    'total' => $pricing['total'],
                    'total_tax' => $pricing['total_tax'],
                    'status' => OrderStatus::ACCEPT,
                    'token' => $request->token,
                    'payment_status' => PaymentStatus::PAID,
                    'order_datetime' => now(),
                    'preparation_time' => app(TenantSettings::class)->group('order_setup')->get('order_setup_food_preparation_time'),
                ]));

                $itemsArray = array_map(function (array $item) use ($tenantId): array {
                    return $item + [
                        'tenant_id' => $tenantId,
                        'order_id' => $this->order->getKey(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }, $pricing['items']);

                OrderItem::insert($itemsArray);

                $this->order->order_serial_no = date('dmy') . $this->order->getKey();
                $currentTime = Carbon::now();
                $endTime = $currentTime->copy()->addMinutes((int) app(TenantSettings::class)->group('order_setup')->get('order_setup_schedule_order_slot_duration'));
                $this->order->delivery_time = $currentTime->format('H:i') . ' - ' . $endTime->format('H:i');
                $this->order->save();

                if ($request->address_id) {
                    $address = Address::query()
                        ->where('tenant_id', $tenantId)
                        ->where('user_id', $customer->getKey())
                        ->findOrFail($request->address_id);

                    OrderAddress::create([
                        'order_id' => $this->order->getKey(),
                        'user_id' => $customer->getKey(),
                        'label' => $address->label,
                        'address' => $address->address,
                        'apartment' => $address->apartment,
                        'latitude' => $address->latitude,
                        'longitude' => $address->longitude,
                    ]);
                }

                if ((int) ($request->coupon_id ?? 0) > 0) {
                    OrderCoupon::create([
                        'order_id' => $this->order->getKey(),
                        'coupon_id' => (int) $request->coupon_id,
                        'user_id' => $customer->getKey(),
                        'discount' => $pricing['discount'],
                    ]);
                }
            });

            return $this->order;
        } catch (HttpException $exception) {
            throw $exception;
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::warning('POS checkout failed', ['exception' => get_class($exception)]);
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function tableOrderStore(TableOrderRequest $request): object
    {
        try {
            DB::transaction(function () use ($request) {
                $tenantId = app(TenantContext::class)->requireCurrent()->getKey();
                $customer = $this->tenantCheckoutCustomer((int) $request->customer_id);
                $this->tenantCheckoutDiningTable((int) $request->dining_table_id, (int) $request->branch_id);

                $requestItems = json_decode($request->items);
                $pricing = $this->calculateTenantCheckout(
                    $requestItems,
                    (int) $request->branch_id,
                    (int) $request->order_type,
                    $request->address_id === null ? null : (int) $request->address_id,
                    (int) $customer->getKey(),
                    $request->coupon_id === null ? null : (int) $request->coupon_id
                );

                $this->order = FrontendOrder::create(array_merge($request->validated(), [
                    'tenant_id' => $tenantId,
                    'user_id' => $customer->getKey(),
                    'branch_id' => $pricing['branch_id'],
                    'subtotal' => $pricing['subtotal'],
                    'discount' => $pricing['discount'],
                    'delivery_charge' => $pricing['delivery_charge'],
                    'total' => $pricing['total'],
                    'total_tax' => $pricing['total_tax'],
                    'status' => OrderStatus::PENDING,
                    'order_datetime' => now(),
                    'preparation_time' => app(TenantSettings::class)->group('order_setup')->get('order_setup_food_preparation_time'),
                ]));

                $itemsArray = array_map(function (array $item) use ($tenantId): array {
                    return $item + [
                        'tenant_id' => $tenantId,
                        'order_id' => $this->order->getKey(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }, $pricing['items']);

                OrderItem::insert($itemsArray);

                $this->order->order_serial_no = date('dmy') . $this->order->getKey();
                $currentTime = Carbon::now();
                $endTime = $currentTime->copy()->addMinutes((int) app(TenantSettings::class)->group('order_setup')->get('order_setup_schedule_order_slot_duration'));
                $this->order->delivery_time = $currentTime->format('H:i') . ' - ' . $endTime->format('H:i');
                $this->order->save();

                if ((int) ($request->coupon_id ?? 0) > 0) {
                    OrderCoupon::create([
                        'order_id' => $this->order->getKey(),
                        'coupon_id' => (int) $request->coupon_id,
                        'user_id' => $customer->getKey(),
                        'discount' => $pricing['discount'],
                    ]);
                }

                $eventInfo = [
                    'tenant_id' => $tenantId,
                    'order_id' => $this->order->getKey(),
                    'status' => $this->order->status,
                ];
                SendOrderGotMail::dispatch($eventInfo);
                SendOrderGotSms::dispatch($eventInfo);
                SendOrderGotPush::dispatch($eventInfo);
            });

            return $this->order;
        } catch (HttpException $exception) {
            throw $exception;
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::warning('Table checkout failed', ['exception' => get_class($exception)]);
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(Order $order, $auth = false): Order|array
    {
        try {
            if ((int) $order->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
                return [];
            }
            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    return $order;
                } else {
                    return [];
                }
            } else {
                return $order;
            }
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function orderDetails(User $user, Order $order): Order|array
    {
        try {
            if ((int) $order->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
                return [];
            }
            if ($order->user_id == $user->id) {
                return $order->load('transaction', 'orderItems', 'branch', 'user');
            } else {
                return [];
            }
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function deliveryBoyOrderDetails(Order $order): Order|array
    {
        try {
            if ((int) $order->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
                return [];
            }
            if ($order->delivery_boy_id == Auth::user()->id) {
                return $order;
            } else {
                return [];
            }
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function deliveryBoyDeliveredOrderDetails(User $user, Order $order): Order|array
    {
        try {
            if ((int) $order->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
                return [];
            }
            if ($order->delivery_boy_id == $user->id) {
                return $order;
            } else {
                return [];
            }
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function deliveryBoyOrderCount(): array
    {
        try {
            $tenantId = app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id;
            $orderCountArray = [];
            $orderCountArray['total_delivered'] = Order::query()
                ->where('tenant_id', $tenantId)
                ->where(['delivery_boy_id' => Auth::user()->id, 'status' => OrderStatus::DELIVERED])
                ->count();
            $orderCountArray['total_returned'] = Order::query()
                ->where('tenant_id', $tenantId)
                ->where(['delivery_boy_id' => Auth::user()->id, 'status' => OrderStatus::RETURNED])
                ->count();

            return $orderCountArray;
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function deliveryBoyOrderChangeStatus(Order $order, OrderStatusRequest $request): Order
    {
        try {
            if ((int) $order->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
                abort(404);
            }
            
            $transaction = Transaction::where('order_id', $order->id)->first();

            if (!$transaction && $order->payment_status == PaymentStatus::UNPAID) {
                $order->payment_status = PaymentStatus::PAID;
            }
            SendOrderMail::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => OrderStatus::DELIVERED]);
            SendOrderSms::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => OrderStatus::DELIVERED]);
            SendOrderPush::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => OrderStatus::DELIVERED]);
            $order->status = OrderStatus::DELIVERED;
            $order->save();
            return $order;
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function changeStatus(Order $order, $auth = false, OrderStatusRequest $request): Order|array
    {
        try {
            if ((int) $order->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
                abort(404);
            }
            
            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    if ($request->reason) {
                        $order->reason = $request->reason;
                    }

                    if ($request->status == OrderStatus::REJECTED || $request->status == OrderStatus::CANCELED) {
                        if ($order->transaction) {
                            app(PaymentService::class)->cashBack(
                                $order,
                                'credit',
                                rand(111111111111111, 99999999999999)
                            );
                        }
                    }
                    SendOrderMail::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => $request->status]);
                    SendOrderSms::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => $request->status]);
                    SendOrderPush::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => $request->status]);
                    $order->status = $request->status;
                    $order->save();
                }
            } else {
                if ($request->status == OrderStatus::REJECTED || $request->status == OrderStatus::CANCELED) {
                    $request->validate([
                        'reason' => 'required|max:700',
                    ]);

                    if ($request->reason) {
                        $order->reason = $request->reason;
                    }

                    if ($order->transaction) {
                        app(PaymentService::class)->cashBack(
                            $order,
                            'credit',
                            rand(111111111111111, 99999999999999)
                        );
                    }
                }
                SendOrderMail::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => $request->status]);
                SendOrderSms::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => $request->status]);
                SendOrderPush::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => $request->status]);
                $order->status = $request->status;
                $order->save();
            }
            return $order;
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function changePaymentStatus(Order $order, $auth = false, PaymentStatusRequest $request): Order|array
    {
        try {
            if ((int) $order->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
                abort(404);
            }
            
            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    $order->payment_status = $request->payment_status;
                    $order->save();
                    return $order;
                } else {
                    return [];
                }
            } else {
                $order->payment_status = $request->payment_status;
                $order->save();
                return $order;
            }
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }


    public function tokenCreate(Order $order, $auth = false, TableOrderTokenRequest $request): Order|array
    {
        try {
            if ((int) $order->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
                abort(404);
            }
            
            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    $order->token = $request->token;
                    $order->save();
                    return $order;
                } else {
                    return [];
                }
            } else {
                $order->token = $request->token;
                $order->save();
                return $order;
            }
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function selectDeliveryBoy(Order $order, $auth = false, Request $request): Order|array
    {
        try {
            if ((int) $order->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
                abort(404);
            }
            
            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    $order->delivery_boy_id = $request->delivery_boy_id;
                    $order->save();
                    SendOrderDeliveryBoyMail::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => 101]);
                    SendOrderDeliveryBoySms::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => 101]);
                    SendOrderDeliveryBoyPush::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => 101]);
                    return $order;
                } else {
                    return [];
                }
            } else {
                $order->delivery_boy_id = $request->delivery_boy_id;
                $order->save();
                SendOrderDeliveryBoyMail::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => 101]);
                SendOrderDeliveryBoySms::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => 101]);
                SendOrderDeliveryBoyPush::dispatch(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => 101]);
                return $order;
            }
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Order $order)
    {
        try {
            if ((int) $order->tenant_id !== (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id) {
                abort(404);
            }
            
            DB::transaction(function () use ($order) {
                $order->address()?->delete();
                $order->coupon()?->delete();
                $order->orderItems()?->delete();
                $order->delete();
            });
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function salesReportOverview(Request $request)
    {
        try {
            $requests    = $request->all();
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_by') ?? 'desc';

            $tenantId = app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id;
            $orders = Order::query()->where('tenant_id', $tenantId)
                ->with('transaction', 'orderItems')->where(function ($query) use ($requests) {
                if (isset($requests['from_date']) && isset($requests['to_date'])) {
                    $first_date = Date('Y-m-d', strtotime($requests['from_date']));
                    $last_date  = Date('Y-m-d', strtotime($requests['to_date']));
                    $query->whereDate('order_datetime', '>=', $first_date)->whereDate(
                        'order_datetime',
                        '<=',
                        $last_date
                    );
                }
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->orderFilter)) {
                        if ($key === "status") {
                            $query->where($key, (int)$request);
                        } else if ($key === 'payment_method') {
                            if ((int)$request > 0) {
                                if ((int)$request === 1) {
                                    $query->where('payment_method', 1)->where('pos_payment_method', null)->whereDoesntHave('transaction');
                                } else {
                                    $paymentGateway = PaymentGateway::findOrFail((int)$request);
                                    $query->whereHas('transaction', function ($q) use ($paymentGateway) {
                                        $q->where('payment_method', $paymentGateway->slug);
                                    });
                                }
                            } else {
                                $query->where('pos_payment_method', abs((int)$request));
                            }
                        } else if ($key === 'source') {
                            $query->where($key, $request);
                        } else {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                    }

                    if (in_array($key, $this->exceptFilter)) {
                        $explodes = explode('|', $request);
                        if (is_array($explodes)) {
                            foreach ($explodes as $explode) {
                                $query->where('order_type', '!=', $explode);
                            }
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->get();
            $salesReportArray = [];

            $salesReportArray['total_orders'] = $orders->count();
            $salesReportArray['total_earnings'] = AppLibrary::currencyAmountFormat($orders->sum('total'));
            $salesReportArray['total_discounts'] = AppLibrary::currencyAmountFormat($orders->sum('discount'));
            $salesReportArray['total_delivery_charges'] = AppLibrary::currencyAmountFormat($orders->sum('delivery_charge'));

            return $salesReportArray;
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
