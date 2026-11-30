<?php

namespace Webkul\Shop\Http\Requests\Customer;

use App\Support\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Webkul\Core\Rules\PhoneNumber;

/**
 * The customer's own profile update: optional names, required mobile number, optional email and password change.
 */
class ProfileRequest extends FormRequest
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
     * Keep blank names as empty text, and store a supported mobile number in the same form registration uses, so uniqueness
     * checks compare like with like.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['first_name' => (string) $this->input('first_name'), 'last_name' => (string) $this->input('last_name')]);

        if ($phone = MobileNumber::normalize($this->input('phone'))) {
            $this->merge(['phone' => $phone]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $customer = auth()->guard('customer')->user();

        $id = $customer->id;

        return [
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'gender' => 'required|in:Other,Male,Female',
            'date_of_birth' => 'date|before:today',
            'email' => 'nullable|email|unique:customers,email,'.$id.',id,channel_id,'.$customer->channel_id,
            'new_password' => 'confirmed|min:6|required_with:current_password',
            'new_password_confirmation' => 'required_with:new_password',
            'current_password' => 'required_with:new_password',
            'image' => 'array',
            'image.*' => 'mimes:bmp,jpeg,jpg,png,webp',
            'phone' => ['required', new PhoneNumber, 'unique:customers,phone,'.$id],
            'subscribed_to_news_letter' => 'nullable',
        ];
    }
}
