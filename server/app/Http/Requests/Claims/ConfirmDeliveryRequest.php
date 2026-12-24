<?php

namespace App\Http\Requests\Claims;

class ConfirmDeliveryRequest extends ManageClaimRequest
{
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
