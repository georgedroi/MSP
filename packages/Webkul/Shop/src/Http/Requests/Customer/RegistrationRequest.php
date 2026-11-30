<?php

namespace Webkul\Shop\Http\Requests\Customer;

use App\Support\DeliveryCountries;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Webkul\Core\Rules\PostCode;

/**
 * The last registration step for the mobile number: email and password, with optional name and an optional default address
 * that, once started, must be complete.
 */
class RegistrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Compare emails without letter case or surrounding spaces, so one address cannot be registered twice.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'array', 'max:2'],
            'address.0' => ['nullable', 'string', 'max:160', 'required_with:address.1,postcode,city,state'],
            'address.1' => ['nullable', 'string', 'max:160'],
            'postcode' => ['nullable', 'string', 'max:10', new PostCode, 'required_with:address.0,address.1,city,state'],
            'city' => ['nullable', 'string', 'max:100', 'required_with:address.0,address.1,postcode,state'],
            'state' => ['nullable', 'string', Rule::exists('country_states', 'code')->where('country_code', (string) $this->input('country')), 'required_with:address.0,address.1,postcode,city'],
            'country' => ['required', 'in:'.implode(',', DeliveryCountries::CODES)],
            'email' => ['required', 'email', 'max:191', 'unique:customers,email'],
            'password' => ['required', 'min:6'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'email.unique' => trans('manpleasure.register.email-taken'),
            'state.exists' => trans('manpleasure.register.state-invalid'),
            'address.0.required_with' => trans('manpleasure.register.address-incomplete'),
            'postcode.required_with' => trans('manpleasure.register.address-incomplete'),
            'city.required_with' => trans('manpleasure.register.address-incomplete'),
            'state.required_with' => trans('manpleasure.register.address-incomplete'),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'address.0' => trans('manpleasure.register.address'),
        ];
    }
}
