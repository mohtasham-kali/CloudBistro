<?php

namespace App\Services;


use Exception;
use App\Enums\Ask;
use App\Models\Item;
use App\Enums\Status;
use Illuminate\Support\Str;
use App\Models\ItemVariation;
use App\Http\Requests\ItemRequest;
use App\Http\Requests\TranslationRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Http\Requests\ChangeImageRequest;
use App\Enums\OrderStatus;
use App\Support\Tenancy\TenantContext;

class ItemService
{
    private function assertTenantItem(Item $item): void
    {
        abort_unless((int) $item->tenant_id === (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id, 404);
    }

    public $item;
    protected $itemFilter = [
        'name',
        'slug',
        'item_category_id',
        'price',
        'is_featured',
        'item_type',
        'tax_id',
        'status',
        'order',
        'description',
        'except'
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
            $orderType   = $request->get('order_type') ?? 'desc';

            return Item::with('media', 'category', 'tax', 'translations')->where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->itemFilter)) {
                        if ($key == "except") {
                            $explodes = explode('|', $request);
                            if (count($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('id', '!=', $explode);
                                }
                            }
                        } else {
                            if ($key == "item_category_id") {
                                $query->where($key, $request);
                            } else {
                                $query->where($key, 'like', '%' . $request . '%');
                            }
                        }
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

    public function simpleList(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_type') ?? 'desc';

            return Item::with('media', 'category', 'offer', 'translations')->where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->itemFilter)) {
                        if ($key == "except") {
                            $explodes = explode('|', $request);
                            if (count($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('id', '!=', $explode);
                                }
                            }
                        } else {
                            if ($key == "item_category_id") {
                                $query->where($key, $request);
                            } else {
                                $query->where($key, 'like', '%' . $request . '%');
                            }
                        }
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
    public function store(ItemRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $category = \App\Models\ItemCategory::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->findOrFail($request->item_category_id);
                $tax = $request->tax_id
                    ? \App\Models\Tax::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->findOrFail($request->tax_id)
                    : null;
                $this->item = Item::create($request->validated() + ['slug' => Str::slug($request->name)]);
                if ($request->image) {
                    $this->item->addMedia($request->image)->toMediaCollection('item');
                }
                if ($request->variations) {
                    $this->item->variations()->createMany(json_decode($request->variations, true));
                }
            });
            return $this->item;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(ItemRequest $request, Item $item): Item
    {
        $this->assertTenantItem($item);
        try {
            \App\Models\ItemCategory::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->findOrFail($request->item_category_id);
            if ($request->tax_id) {
                \App\Models\Tax::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->findOrFail($request->tax_id);
            }
            DB::transaction(function () use ($request, $item) {
                $item->update($request->validated() + ['slug' => Str::slug($request->name)]);
                if ($request->image) {
                    $item->addMedia($request->image)->toMediaCollection('item');
                }
                if ($request->variations) {
                    $variationIdsArray    = [];
                    $variationDeleteArray = [];
                    $oldVariations        = $item->variations->pluck('id')->toArray();
                    foreach (json_decode($request->variations, true) as $variation) {
                        if (isset($variation['id'])) {
                            $variationIdsArray[] = $variation['id'];
                            $item->variations()->where('id', $variation['id'])->update([
                                'name'             => $variation['name'],
                                'price' => $variation['price'],
                            ]);
                        } else {
                            $item->variations()->create($variation);
                        }
                    }

                    if ($variationIdsArray) {
                        foreach ($oldVariations as $oldVariation) {
                            if (!in_array($oldVariation, $variationIdsArray)) {
                                $variationDeleteArray[] = $oldVariation;
                            }
                        }
                    }

                    if ($variationDeleteArray) {
                        $item->variations()->whereIn('id', $variationDeleteArray)->delete();
                    }
                }
            });
            return Item::find($item->id);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Item $item)
    {
        $this->assertTenantItem($item);
        try {
            DB::transaction(function () use ($item) {
                $item->variations()->delete();
                $item->extras()->delete();
                $item->addons()->delete();
                $item->delete();
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(Item $item): Item
    {
        $this->assertTenantItem($item);
        try {
            return $item->load('media', 'category', 'tax', 'offer', 'addons', 'variations', 'extras', 'translations');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function saveTranslations(TranslationRequest $request, Item $item): \Illuminate\Http\Response|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        $this->assertTenantItem($item);
        try {
            $translations = $request->input('translations', []);
            foreach ($translations as $locale => $fields) {
                foreach ($fields as $key => $value) {
                    $item->translations()->updateOrCreate(
                        ['locale' => $locale, 'key' => $key],
                        ['value' => $value]
                    );
                }
            }
            return response(['message' => trans('all.message.translations_saved_successfully')], 200);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function changeImage(ChangeImageRequest $request, Item $item): Item
    {
        $this->assertTenantItem($item);
        try {
            if ($request->image) {
                $item->clearMediaCollection('item');
                $item->addMedia($request->image)->toMediaCollection('item');
            }
            return $item;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function featuredItems()
    {
        try {
            return Item::with('media', 'category', 'offer', 'translations')->where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->where(['is_featured' => Ask::YES, 'status' => Status::ACTIVE])->inRandomOrder()->limit(8)->get();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function mostPopularItems()
    {
        try {
            return Item::with('media', 'category', 'offer', 'translations')->withCount('orders')->where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->where(['status' => Status::ACTIVE])->orderBy('orders_count', 'desc')->limit(6)->get();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function itemReport(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';

            return Item::with('category')
                ->where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)
                ->withSum(['orders as orders_count' => function ($query) use ($requests) {
                    $query->whereHas('order', function ($q) use ($requests) {
                        $q->where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)
                            ->where('status', OrderStatus::DELIVERED);
                        if (isset($requests['from_date']) && isset($requests['to_date'])) {
                            $first_date = date('Y-m-d 00:00:00', strtotime($requests['from_date']));
                            $last_date  = date('Y-m-d 23:59:59', strtotime($requests['to_date']));
                            $q->whereBetween('order_datetime', [$first_date, $last_date]);
                        }
                    });
                }], 'quantity')
                ->where(function ($query) use ($requests) {
                    foreach ($requests as $key => $request) {
                        if (in_array($key, $this->itemFilter)) {
                            if ($key == "except") {
                                $explodes = explode('|', $request);
                                if (count($explodes)) {
                                    foreach ($explodes as $explode) {
                                        $query->where('id', '!=', $explode);
                                    }
                                }
                            } else {
                                $query->where($key, 'like', '%' . $request . '%');
                            }
                        }
                    }
                })
                ->whereHas('orders', function ($query) use ($requests) {
                    $query->whereHas('order', function ($q) use ($requests) {
                        $q->where('status', OrderStatus::DELIVERED);
                        if (isset($requests['from_date']) && isset($requests['to_date'])) {
                            $first_date = date('Y-m-d 00:00:00', strtotime($requests['from_date']));
                            $last_date  = date('Y-m-d 23:59:59', strtotime($requests['to_date']));
                            $q->whereBetween('order_datetime', [$first_date, $last_date]);
                        }
                    });
                })
                ->orderBy('orders_count', 'desc')
                ->$method($methodValue);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function itemDetails(Item $item)
    {
        $this->assertTenantItem($item);
        return $item->load('media', 'category', 'tax', 'offer', 'addons', 'variations', 'variations.itemAttribute.translations', 'extras', 'translations');
    }
}
