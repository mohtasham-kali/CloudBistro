<?php

namespace App\Http\Requests;


use App\Enums\Ask;
use App\Rules\ValidPhone;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class SignupPhoneRequest extends FormRequest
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
        $tenantId = $this->attributes->get('tenant')?->id;

        return [
            'phone' => ['required', 'string', 'max:190', new ValidPhone(), Rule::unique('users', 'phone')->where('tenant_id', $tenantId)->whereNull('deleted_at')->where('is_guest', Ask::NO)],
            'code'  => ['required', 'string'],
        ];
    }
}