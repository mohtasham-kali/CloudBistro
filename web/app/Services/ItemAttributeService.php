<?php

namespace App\Services;


use Exception;
use App\Models\ItemAttribute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Http\Requests\ItemAttributeRequest;
use App\Http\Requests\TranslationRequest;
use App\Support\Tenancy\TenantContext;

class ItemAttributeService
{
    private function assertTenantAttribute(ItemAttribute $attribute): void
    {
        abort_unless((int) $attribute->tenant_id === (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id, 404);
    }

    public $itemAttribute;
    protected $itemAttributeFilter = [
        'name',
        'status'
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

            return ItemAttribute::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->itemAttributeFilter)) {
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
    public function store(ItemAttributeRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $this->itemAttribute = ItemAttribute::create($request->validated());
            });
            return $this->itemAttribute;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(ItemAttributeRequest $request, ItemAttribute $itemAttribute): ItemAttribute
    {
        $this->assertTenantAttribute($itemAttribute);
        try {
            DB::transaction(function () use ($request, $itemAttribute) {
                $itemAttribute->update($request->validated());
            });
            return $itemAttribute;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(ItemAttribute $itemAttribute)
    {
        $this->assertTenantAttribute($itemAttribute);
        try {
            DB::transaction(function () use ($itemAttribute) {
                $itemAttribute->delete();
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
    public function show(ItemAttribute $itemAttribute): ItemAttribute
    {
        $this->assertTenantAttribute($itemAttribute);
        try {
            return $itemAttribute->load('translations');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function saveTranslations(TranslationRequest $request, ItemAttribute $itemAttribute): \Illuminate\Http\Response|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        $this->assertTenantAttribute($itemAttribute);
        try {
            foreach ($request->input('translations', []) as $locale => $fields) {
                foreach ($fields as $key => $value) {
                    $itemAttribute->translations()->updateOrCreate(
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
}
