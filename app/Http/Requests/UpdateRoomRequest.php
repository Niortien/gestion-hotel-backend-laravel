<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $roomId = $this->route('id');

        return [
            'number'   => "sometimes|string|max:20|unique:rooms,number,{$roomId}",
            'floor'    => 'sometimes|integer|min:0',
            'type'     => 'sometimes|in:SINGLE,DOUBLE,SUITE',
            'status'   => 'sometimes|in:LIBRE,OCCUPEE,TRAVAUX,NETTOYAGE',
            'price'    => 'sometimes|numeric|min:0',
            'currency' => 'sometimes|in:EUR,FCFA,USD',
            'guest_id' => 'sometimes|nullable|uuid|exists:guests,id',
        ];
    }
}
