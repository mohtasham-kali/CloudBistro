<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\Tenancy\TenantContext;

class BranchRequest extends FormRequest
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
        $routeModel = $this->route('branch');
        $ignoreId = is_object($routeModel) && method_exists($routeModel, 'getKey')
            ? $routeModel->getKey()
            : ($routeModel ?? $this->route('branch.id'));


        return [
            'name'      => [
                'required',
                'string',
                'max:190',
                Rule::unique('branches', 'name')->where(fn ($query) => $query->where('tenant_id', $tenantId))->ignore($ignoreId)
            ],
            'email'     => ['nullable', 'email', 'max:190'],
            'phone'     => ['nullable', 'string', 'max:20'],
            'latitude'  => ['nullable', 'max:190'],
            'longitude' => ['nullable', 'max:190'],
            'city'      => ['required', 'string', 'max:190'],
            'state'     => ['required', 'string', 'max:190'],
            'zip_code'  => ['required', 'string'],
            'address'   => ['required', 'string', 'max:500'],
            'status'    => ['required', 'numeric', 'max:24'],
        ];
    }
}
