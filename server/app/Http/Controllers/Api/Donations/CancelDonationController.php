<?php

namespace App\Http\Controllers\Api\Donations;

use App\Actions\Donations\CancelDonation;
use App\Http\Controllers\Controller;
use App\Http\Resources\DonationResource;
use App\Models\Donation;
use Illuminate\Support\Facades\Gate;

class CancelDonationController extends Controller
{
    public function __invoke(Donation $donation, CancelDonation $cancelDonation): DonationResource
    {
        Gate::authorize('delete', $donation);

        abort_unless($cancelDonation->execute($donation), 409, 'لا يمكن إلغاء التبرع بعد حجزه.');

        return DonationResource::make($donation->refresh());
    }
}