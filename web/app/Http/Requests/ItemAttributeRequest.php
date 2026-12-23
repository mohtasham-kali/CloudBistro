<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\Tenancy\TenantContext;

class ItemAttributeRequest extends FormRequest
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
        return [
            'name'        => [
                'required',
                'string',
                'max:190',
                Rule::unique("item_attributes", "name")->where(fn ($query) => $query->where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id))->ignore($this->route('itemAttribute.id'))
            ],
            'status'      => ['required', 'numeric', 'max:24']
        ];
    }
}
