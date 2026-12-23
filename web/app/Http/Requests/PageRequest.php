<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\Tenancy\TenantContext;

class PageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->requireCurrent()->getKey();
        $routeModel = $this->route('page');
        $ignoreId = is_object($routeModel) && method_exists($routeModel, 'getKey')
            ? $routeModel->getKey()
            : ($routeModel ?? $this->route('page.id'));

        return [
            'title'        => [
                'required',
                'string',
                'max:190',
                Rule::unique('pages', 'title')->where(fn ($query) => $query->where('tenant_id', $tenantId))->ignore($ignoreId)
            ],
            'description'     => ['required', 'string'],
            'template_id'     => ['nullable', 'numeric'],
            'status'          => ['required', 'numeric', 'max:24'],
            'image'           => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048']
        ];
    }
}
