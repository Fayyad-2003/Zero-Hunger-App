<?php

namespace App\Http\Controllers\Api\Donations;

use App\Actions\Donations\UpdateDonation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Donations\UpdateDonationRequest;
use App\Http\Resources\DonationResource;
use App\Models\Donation;

class UpdateDonationController extends Controller
{
    public function __invoke(UpdateDonationRequest $request, Donation $donation, UpdateDonation $updateDonation): DonationResource
    {
        abort_unless(
            $updateDonation->execute($donation, $request->validated()),
            409,
            'لا يمكن تعديل التبرع بعد حجزه.',
        );

        return DonationResource::make($donation->refresh());
    }
}