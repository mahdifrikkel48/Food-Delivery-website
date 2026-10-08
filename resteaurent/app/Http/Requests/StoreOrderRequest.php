<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:120'],
            'phone'          => ['required', 'string', 'max:30'],
            'address'        => ['required', 'string', 'max:255'],
            'date'           => ['required', 'date', 'after_or_equal:today'],
            'time'           => ['required', 'date_format:H:i'],
            'notes'          => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:cash,card'],
            'card_last4'     => ['required_if:payment_method,card', 'nullable', 'digits:4'],

            'items'          => ['required', 'array', 'min:1', 'max:50'],
            'items.*.name'   => ['required', 'string', 'exists:products,name'],
            'items.*.qty'    => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}