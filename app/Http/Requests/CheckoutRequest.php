<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:100'],
            'recipient_phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'shipping_address' => ['required', 'string', 'min:10', 'max:500'],
            'notes' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return [
            'recipient_name' => 'nama penerima',
            'recipient_phone' => 'nomor HP penerima',
            'shipping_address' => 'alamat pengiriman',
            'notes' => 'catatan',
        ];
    }

    public function messages(): array
    {
        return ['recipient_phone.regex' => 'Format nomor HP tidak valid. Contoh: 081234567890.'];
    }
}
