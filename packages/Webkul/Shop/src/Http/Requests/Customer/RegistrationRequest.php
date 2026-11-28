<?php

namespace Webkul\Shop\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Webkul\Core\Rules\PostCode;

/**
 * The last registration step: name, default address, email and password for the already proven mobile number.
 */
class RegistrationRequest extends FormRequest
{
    /**
     * Countries the store delivers to, which are also the countries its mobile numbers come from.
     */
    public const COUNTRIES = ['MY', 'SG'];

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
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'address' => ['required', 'array', 'min:1', 'max:2'],
            'address.0' => ['required', 'string', 'max:160'],
            'address.1' => ['nullable', 'string', 'max:160'],
            'postcode' => ['required', 'string', 'max:10', new PostCode],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', Rule::exists('country_states', 'code')->where('country_code', (string) $this->input('country'))],
            'country' => ['required', 'in:'.implode(',', self::COUNTRIES)],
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
