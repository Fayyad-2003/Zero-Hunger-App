<?php

namespace App\Http\Requests;

class ConfirmDeliveryRequest extends ManageClaimRequest
{
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
