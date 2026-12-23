<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\Tenancy\TenantContext;

class AdministratorAddressRequest extends FormRequest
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
        $addressRoute = $this->route('address');
        $addressId = is_object($addressRoute) && method_exists($addressRoute, 'getKey')
            ? $addressRoute->getKey()
            : ($addressRoute ?? $this->route('address.id'));
        $userRoute = $this->route('administrator');
        $userId = is_object($userRoute) && method_exists($userRoute, 'getKey')
            ? $userRoute->getKey()
            : ($userRoute ?? $this->route('administrator.id'));

        return [
            'label'     => ['required', 'string', 'max:190', Rule::unique('addresses', 'label')->where(fn ($query) => $query->where('tenant_id', $tenantId)->where('user_id', $userId))->ignore($addressId)],
            'latitude'  => ['required', 'max:190'],
            'longitude' => ['required', 'max:190'],
            'address'   => ['required', 'string', 'max:500'],
            'apartment' => ['nullable', 'string', 'max:200'],
        ];
    }
}