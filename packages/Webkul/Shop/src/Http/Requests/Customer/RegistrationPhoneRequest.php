<?php

namespace Webkul\Shop\Http\Requests\Customer;

use App\Support\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Webkul\Customer\Facades\Captcha;

/**
 * The first registration step: the mobile number that will be verified before any other details are asked for.
 */
class RegistrationPhoneRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Join the selected country code to the local number so one mobile number maps to one account.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => MobileNumber::fromCountry($this->input('country_code'), $this->input('phone')) ?? $this->input('phone'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return Captcha::getValidations([
            'phone' => ['required', 'regex:/^\+(601\d{8,9}|65[89]\d{7})$/', 'unique:customers,phone'],
        ]);
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return array_merge(Captcha::getValidationMessages(), [
            'phone.required' => trans('manpleasure.phone.invalid'),
            'phone.regex' => trans('manpleasure.phone.invalid'),
            'phone.unique' => trans('manpleasure.phone.taken'),
        ]);
    }
}
