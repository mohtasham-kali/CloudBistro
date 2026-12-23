<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\Tenancy\TenantContext;

class KioskMachineRequest extends FormRequest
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
        $routeModel = $this->route('kioskMachine');
        $ignoreId = is_object($routeModel) && method_exists($routeModel, 'getKey')
            ? $routeModel->getKey()
            : ($routeModel ?? $this->route('kioskMachine.id'));

        return [
            'machine_id' => ['required', 'string', 'max:190', Rule::unique('kiosk_machines', 'machine_id')->where(fn ($query) => $query->where('tenant_id', $tenantId))->ignore($ignoreId)],
            'branch_id'  => ['required', 'numeric', 'max:24'],
            'user_id'    => ['required', 'numeric', 'max:24'],
            'username'   => ['required', 'string', 'max:190', Rule::unique('kiosk_machines', 'username')->where(fn ($query) => $query->where('tenant_id', $tenantId))->ignore($ignoreId)],
            'password'              => [
                $this->route('kioskMachine.id') ? 'nullable' : 'required',
                'string',
                'min:6'
            ],
            'status'     => ['required', 'numeric', 'max:24'],
        ];
    }

    public function messages(): array
    {
        return [
            'machine_id.required' => trans('all.message.machine_id_required'),
            'branch_id.required'  => trans('all.message.branch_id_required'),
            'user_id.required'    => trans('all.message.user_id_required')
        ];
    }
}