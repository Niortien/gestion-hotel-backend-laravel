<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'number'   => 'required|string|max:20',
            'floor'    => 'required|integer|min:0',
            'type'     => 'required|in:SINGLE,DOUBLE,SUITE',
            'status'   => 'sometimes|in:LIBRE,OCCUPEE,TRAVAUX,NETTOYAGE',
            'price'    => 'required|numeric|min:0',
            'currency' => 'sometimes|in:EUR,FCFA,USD',
        ];
    }
}
