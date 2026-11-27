<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bank_name' => ['required', 'string', 'max:50'],
            'account_name' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'transfer_date' => ['required', 'date', 'before_or_equal:today'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // terima input "150.000" atau "Rp 150.000"
        if ($this->filled('amount')) {
            $this->merge(['amount' => preg_replace('/\D/', '', (string) $this->input('amount'))]);
        }
    }

    public function attributes(): array
    {
        return [
            'bank_name' => 'bank tujuan',
            'account_name' => 'nama pemilik rekening',
            'amount' => 'jumlah transfer',
            'transfer_date' => 'tanggal transfer',
            'proof' => 'bukti transfer',
        ];
    }
}
