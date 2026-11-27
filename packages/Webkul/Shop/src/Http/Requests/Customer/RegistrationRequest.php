<?php

namespace Webkul\Shop\Http\Requests\Customer;

use App\Support\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Webkul\Customer\Facades\Captcha;

class RegistrationRequest extends FormRequest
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
     *
     * @return array
     */
    public function rules()
    {
        $rules = [
            'username' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^\+(601\d{8,9}|65[89]\d{7})$/', 'unique:customers,phone'],
            'password' => 'required|min:6',
            'agreement' => 'accepted',
        ];

        return Captcha::getValidations($rules);
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return array_merge(Captcha::getValidationMessages(), [
            'phone.required' => trans('manpleasure.phone.invalid'),
            'phone.regex' => trans('manpleasure.phone.invalid'),
            'phone.unique' => trans('manpleasure.phone.taken'),
            'agreement.accepted' => trans('manpleasure.phone.agreement-required'),
        ]);
    }
}
