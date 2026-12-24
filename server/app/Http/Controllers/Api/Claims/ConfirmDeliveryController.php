<?php

namespace App\Http\Controllers\Api\Claims;

use App\Actions\Claims\ConfirmDelivery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Claims\ConfirmDeliveryRequest;
use App\Http\Resources\ClaimResource;
use App\Models\Claim;

class ConfirmDeliveryController extends Controller
{
    public function __invoke(ConfirmDeliveryRequest $request, Claim $claim, ConfirmDelivery $confirmDelivery): ClaimResource
    {
        abort_unless(
            $confirmDelivery->execute($claim, $request->validated('notes')),
            409,
            'يجب تأكيد الاستلام قبل التسليم.',
        );

        return ClaimResource::make($claim->refresh()->load('donation'));
    }
}
