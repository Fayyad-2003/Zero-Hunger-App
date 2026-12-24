<?php

namespace App\Http\Requests;

class ConfirmPickupRequest extends ManageClaimRequest
{
    public function rules(): array
    {
        return [
            'pickup_code' => ['required', 'string', 'digits:6'],
        ];
    }
}
