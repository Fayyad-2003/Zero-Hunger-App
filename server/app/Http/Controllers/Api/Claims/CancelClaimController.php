<?php

namespace App\Http\Controllers\Api\Claims;

use App\Actions\Claims\CancelClaim;
use App\Http\Controllers\Controller;
use App\Http\Requests\Claims\ManageClaimRequest;
use App\Http\Resources\ClaimResource;
use App\Models\Claim;

class CancelClaimController extends Controller
{
    public function __invoke(ManageClaimRequest $request, Claim $claim, CancelClaim $cancelClaim): ClaimResource
    {
        abort_unless($cancelClaim->execute($claim), 409, 'لا يمكن إلغاء هذا الحجز بعد الاستلام.');

        return ClaimResource::make($claim->refresh());
    }
}
