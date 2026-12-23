<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\Tenancy\TenantContext;

class AnalyticRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize() : bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules() : array
    {
        $tenantId = app(TenantContext::class)->requireCurrent()->getKey();
        $routeModel = $this->route('analytic');
        $ignoreId = is_object($routeModel) && method_exists($routeModel, 'getKey')
            ? $routeModel->getKey()
            : ($routeModel ?? $this->route('analytic.id'));

        return [
            'name'   => ['required', 'string', 'max:200', Rule::unique('analytics', 'name')->where(fn ($query) => $query->where('tenant_id', $tenantId))->ignore($ignoreId)],
            'status' => ['required', 'numeric'],
        ];
    }
}
