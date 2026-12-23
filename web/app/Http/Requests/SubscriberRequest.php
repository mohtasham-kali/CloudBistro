<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\Tenancy\TenantContext;

class SubscriberRequest extends FormRequest
{

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $tenantId = app(TenantContext::class)->requireCurrent()->getKey();

        return [
            'email' => [
                'required',
                'string',
                'max:100',
                Rule::unique('subscribers', 'email')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
        ];
    }
}
