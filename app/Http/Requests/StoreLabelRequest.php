<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLabelRequest extends FormRequest
{
    public const STATES = [
        'AL', 'AK', 'AZ', 'AR', 'CA', 'CO', 'CT', 'DE', 'DC', 'FL', 'GA', 'HI', 'ID', 'IL', 'IN', 'IA', 'KS', 'KY', 'LA', 'ME', 'MD',
        'MA', 'MI', 'MN', 'MS', 'MO', 'MT', 'NE', 'NV', 'NH', 'NJ', 'NM', 'NY', 'NC', 'ND', 'OH', 'OK', 'OR', 'PA', 'RI', 'SC', 'SD',
        'TN', 'TX', 'UT', 'VT', 'VA', 'WA', 'WV', 'WI', 'WY',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $address = fn (string $p) => [
            "$p.name" => ['required', 'string', 'max:100'],
            "$p.street1" => ['required', 'string', 'max:150'],
            "$p.street2" => ['nullable', 'string', 'max:150'],
            "$p.city" => ['required', 'string', 'max:100'],
            "$p.state" => ['required', Rule::in(self::STATES)],
            "$p.zip" => ['required', 'regex:/^\d{5}(-\d{4})?$/'],
            "$p.phone" => ['nullable', 'string', 'max:30'],
        ];

        return array_merge($address('from'), $address('to'), [
            'parcel.weight' => ['required', 'numeric', 'decimal:0,2', 'min:0.1', 'max:1120'],
            'parcel.length' => ['required', 'numeric', 'decimal:0,2', 'min:0.1', 'max:108'],
            'parcel.width' => ['required', 'numeric', 'decimal:0,2', 'min:0.1', 'max:108'],
            'parcel.height' => ['required', 'numeric', 'decimal:0,2', 'min:0.1', 'max:108'],
        ]);
    }
}
