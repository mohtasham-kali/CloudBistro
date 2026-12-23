<?php

namespace App\Services;


use Exception;
use App\Models\Tax;
use App\Models\Coupon;
use App\Support\Tenancy\TenantContext;
use App\Models\Item;
use App\Enums\TaxType;
use App\Models\Address;
use App\Enums\OrderType;
use App\Models\OrderItem;
use App\Enums\OrderStatus;
use App\Models\OrderCoupon;
use App\Events\SendOrderSms;
use App\Models\OrderAddress;
use App\Events\SendOrderMail;
use App\Events\SendOrderPush;
use App\Libraries\AppLibrary;
use App\Models\FrontendOrder;
use App\Events\SendOrderGotSms;
use App\Events\SendOrderGotMail;
use App\Events\SendOrderGotPush;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\OrderRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Http\Requests\OrderStatusRequest;

class FrontendOrderService
{

    public object $frontendOrder;
    protected array $frontendOrderFilter = [
        'order_serial_no',
        'user_id',
        'branch_id',
        'total',
        'order_type',
        'order_datetime',
        'payment_method',
        'payment_status',
        'status',
        'delivery_boy_id'
    ];

    protected array $exceptFilter = [
        'excepts'
    ];

    /**
     * @throws Exception
     */
    public function myOrder(PaginateRequest $request)
    {
        try {
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $frontendOrderColumn = $request->get('order_column') ?? 'id';
            $frontendOrderType = $request->get('order_by') ?? 'desc';

            return FrontendOrder::with('transaction', 'orderItems', 'branch', 'user')->where('tenant_id', app(TenantContext::class)->requireCurrent()->id)->where('order_type', "!=", OrderType::POS)->where(function ($query) use ($requests) {
                $query->where('user_id', auth()->user()->id);
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->frontendOrderFilter)) {
                        if ($key === "status") {
                            $query->where($key, (int)$request);
                        } else {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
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
            })->orderBy($frontendOrderColumn, $frontendOrderType)->$method(
                $methodValue
            );
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function myOrderStore(OrderRequest $request): object
    {
        try {
            DB::transaction(function () use ($request) {
                $tenantId = app(TenantContext::class)->requireCurrent()->getKey();
                $userId = (int) Auth::id();
                $requestItems = json_decode($request->items);
                $pricing = app(OrderService::class)->calculateTenantCheckout(
                    $requestItems,
                    $request->branch_id === null ? null : (int) $request->branch_id,
                    (int) $request->order_type,
                    $request->address_id === null ? null : (int) $request->address_id,
                    $userId,
                    $request->coupon_id === null ? null : (int) $request->coupon_id
                );

                $this->frontendOrder = FrontendOrder::create(array_merge($request->validated(), [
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
                        'order_id' => $this->frontendOrder->getKey(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }, $pricing['items']);
                OrderItem::insert($itemsArray);

                $this->frontendOrder->order_serial_no = date('dmy') . $this->frontendOrder->getKey();
                $this->frontendOrder->save();

                if ($request->address_id) {
                    $address = Address::query()
                        ->where('tenant_id', $tenantId)
                        ->where('user_id', $userId)
                        ->findOrFail($request->address_id);

                    OrderAddress::create([
                        'order_id' => $this->frontendOrder->getKey(),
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
                        'order_id' => $this->frontendOrder->getKey(),
                        'coupon_id' => (int) $request->coupon_id,
                        'user_id' => $userId,
                        'discount' => $pricing['discount'],
                    ]);
                }

                $eventInfo = [
                    'tenant_id' => $tenantId,
                    'order_id' => $this->frontendOrder->getKey(),
                    'status' => $this->frontendOrder->status,
                ];
                SendOrderMail::dispatch($eventInfo);
                SendOrderSms::dispatch($eventInfo);
                SendOrderPush::dispatch($eventInfo);
                SendOrderGotMail::dispatch($eventInfo);
                SendOrderGotSms::dispatch($eventInfo);
                SendOrderGotPush::dispatch($eventInfo);
            });

            return $this->frontendOrder;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            Log::warning('Frontend checkout failed', ['exception' => get_class($exception)]);
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(FrontendOrder $frontendOrder): FrontendOrder|array
    {
        try {
            if ($frontendOrder->tenant_id === app(TenantContext::class)->requireCurrent()->id && $frontendOrder->user_id == Auth::user()->id) {
                return $frontendOrder;
            }
            return [];
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function changeStatus(FrontendOrder $frontendOrder, OrderStatusRequest $request): FrontendOrder
    {
        try {
            if ($frontendOrder->user_id == Auth::user()->id) {
                if ($request->status == OrderStatus::CANCELED) {
                    if ($frontendOrder->status >= OrderStatus::ACCEPT) {
                        throw new Exception(trans('all.message.order_accept'), 422);
                    } else {
                        if ($frontendOrder->transaction) {
                            app(PaymentService::class)->cashBack(
                                $frontendOrder,
                                'credit',
                                rand(111111111111111, 99999999999999)
                            );
                        }
                        SendOrderMail::dispatch(['tenant_id' => $frontendOrder->tenant_id, 'order_id' => $frontendOrder->id, 'status' => $request->status]);
                        SendOrderSms::dispatch(['tenant_id' => $frontendOrder->tenant_id, 'order_id' => $frontendOrder->id, 'status' => $request->status]);
                        SendOrderPush::dispatch(['tenant_id' => $frontendOrder->tenant_id, 'order_id' => $frontendOrder->id, 'status' => $request->status]);
                        $frontendOrder->status = $request->status;
                        $frontendOrder->save();
                    }
                }
            }
            return $frontendOrder;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
