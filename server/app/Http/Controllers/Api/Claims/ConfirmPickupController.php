<?php

namespace App\Http\Controllers\Api\Claims;

use App\Actions\Claims\ConfirmPickup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Claims\ConfirmPickupRequest;
use App\Http\Resources\ClaimResource;
use App\Models\Claim;
use Illuminate\Validation\ValidationException;

class ConfirmPickupController extends Controller
{
    public function __invoke(ConfirmPickupRequest $request, Claim $claim, ConfirmPickup $confirmPickup): ClaimResource
    {
        $pickupCode = $claim->pickup_code;
        $submittedCode = $request->validated('pickup_code');

        if (! \is_string($pickupCode) || ! hash_equals($pickupCode, $submittedCode)) {
            throw ValidationException::withMessages([
                'pickup_code' => 'رمز الاستلام غير صحيح.',
            ]);
        }

        abort_unless($confirmPickup->execute($claim), 409, 'لا يمكن تأكيد استلام هذا الحجز.');

        return ClaimResource::make($claim->refresh()->load('donation'));
    }
}
