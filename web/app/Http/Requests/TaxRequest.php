<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\Tenancy\TenantContext;

class TaxRequest extends FormRequest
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
        $routeModel = $this->route('tax');
        $ignoreId = is_object($routeModel) && method_exists($routeModel, 'getKey')
            ? $routeModel->getKey()
            : ($routeModel ?? $this->route('tax.id'));

        return [
            'name'              => [
                'required',
                'string',
                'max:190'
            ],
            'code'              => [
                'required',
                'string',
                'max:20',
                Rule::unique('taxes', 'code')->where(fn ($query) => $query->where('tenant_id', $tenantId))->ignore($ignoreId)
            ],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'status'   => ['required', 'numeric', 'max:24'],
        ];
    }
}
