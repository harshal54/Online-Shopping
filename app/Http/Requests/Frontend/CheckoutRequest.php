<?php

namespace App\Http\Requests\Frontend;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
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
            'address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'shipping_name' => ['required', 'string', 'max:255'],
            'shipping_phone' => ['required', 'numeric', 'digits_between:10,11'],
            'shipping_email' => ['nullable', 'email', 'max:255'],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'shipping_city' => ['required', 'string', 'max:120'],
            'shipping_state' => ['required', 'string', 'max:120'],
            'shipping_pincode' => ['required', 'string', 'max:20'],
            'shipping_country' => ['nullable', 'string', 'max:120'],
            'payment_method' => ['required', 'string', 'in:razorpay,cod'],
            'save_address' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'shipping_name.required' => 'Please enter the recipient full name.',
            'shipping_phone.required' => 'Please enter a contact phone number for delivery.',
            'shipping_phone.numeric' => 'Phone number must contain only digits (0-9).',
            'shipping_phone.digits_between' => 'Phone number must be at least 10 and not more than 11 digits (Indian number format).',
            'shipping_address.required' => 'Please enter your street address and landmark.',
            'shipping_city.required' => 'Please enter your city.',
            'shipping_state.required' => 'Please enter your state.',
            'shipping_pincode.required' => 'Please enter your postal / PIN code.',
            'payment_method.in' => 'Please select a valid payment method (Online via Razorpay or Cash on Delivery).',
        ];
    }
}
