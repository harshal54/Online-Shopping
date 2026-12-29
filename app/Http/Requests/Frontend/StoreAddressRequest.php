<?php

namespace App\Http\Requests\Frontend;

use Illuminate\Foundation\Http\FormRequest;

class StoreAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'numeric', 'digits_between:10,11'],
            'address' => ['required', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'pincode' => ['required', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:120'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Please enter the recipient full name.',
            'phone.required' => 'Please enter a contact phone number.',
            'phone.numeric' => 'Phone number must contain only digits (0-9).',
            'phone.digits_between' => 'Phone number must be at least 10 and not more than 11 digits (Indian number format).',
            'address.required' => 'Please enter your street address and landmark.',
            'city.required' => 'Please enter your city.',
            'state.required' => 'Please enter your state.',
            'pincode.required' => 'Please enter your postal / PIN code.',
        ];
    }
}
