<?php

namespace App\Services;


use Exception;
use App\Models\Item;
use App\Models\ItemAddon;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\PaginateRequest;
use App\Http\Requests\ItemAddonRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Support\Tenancy\TenantContext;

class ItemAddonService
{
    private function assertTenantItem(Item $item): void
    {
        abort_unless((int) $item->tenant_id === (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id, 404);
    }

    private function assertAddonParent(Item $item, ItemAddon $addon): void
    {
        $this->assertTenantItem($item);
        abort_unless((int) $addon->item_id === (int) $item->id, 404);
    }

    public $itemExtra;
    protected $itemExtraFilter = [
        'item_id',
        'name',
        'price',
        'status'
    ];

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request, Item $item)
    {
        $this->assertTenantItem($item);
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_type') ?? 'desc';

            return ItemAddon::with('item', 'addonItem')->where(['item_id' => $item->id])->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->itemExtraFilter)) {
                        $query->where($key, 'like', '%' . $request . '%');
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method(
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
    public function store(ItemAddonRequest $request, Item $item)
    {
        $this->assertTenantItem($item);
        Item::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->findOrFail($request->addon_item_id);
        try {
            return ItemAddon::create($request->validated() + ['item_id' => $item->id]);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Item $item, ItemAddon $itemExtra)
    {
        $this->assertAddonParent($item, $itemExtra);
        try {
            if ($item->id == $itemExtra->item_id) {
                $itemExtra->delete();
            } else {
                throw new Exception(trans('all.item_match'), 422);
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}