<?php

namespace App\Actions\Donations;

use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class ListAvailableDonations
{
    private const PER_PAGE = 15;

    /** The most rows a nearby search looks at, so a wide box stays cheap. */
    private const NEARBY_LIMIT = 500;

    /**
     * Newest first, or, given a point, nearest first within the radius.
     * Nearby results carry an approximate position and distance only:
     * the exact location is still shared after a claim.
     *
     * @param  array{lat: float, lng: float, radiusKm: int}|null  $near
     * @return LengthAwarePaginator<int, Donation>
     */
    public function execute(?array $near = null): LengthAwarePaginator
    {
        if ($near === null) {
            return $this->available()
                ->select(['id', 'title', 'description', 'quantity_kg', 'expires_at'])
                ->orderByDesc('id')
                ->paginate(self::PER_PAGE);
        }

        $box = Geo::boundingBox($near['lat'], $near['lng'], $near['radiusKm']);

        $donations = $this->available()
            ->select(['id', 'title', 'description', 'quantity_kg', 'expires_at', 'latitude', 'longitude'])
            ->whereBetween('latitude', [$box['minLat'], $box['maxLat']])
            ->whereBetween('longitude', [$box['minLng'], $box['maxLng']])
            ->orderByDesc('id')
            ->limit(self::NEARBY_LIMIT)
            ->get()
            ->map(function (Donation $donation) use ($near): Donation {
                $lat = Geo::approximate((float) $donation->latitude);
                $lng = Geo::approximate((float) $donation->longitude);
                $donation->offsetUnset('latitude');
                $donation->offsetUnset('longitude');

                // Measured from the approximate point, so the distance
                // tells no more than the position shown.
                $donation->setAttribute('approx_latitude', $lat);
                $donation->setAttribute('approx_longitude', $lng);
                $donation->setAttribute('distance_km', round(Geo::distanceKm($near['lat'], $near['lng'], $lat, $lng), 1));

                return $donation;
            })
            ->filter(fn (Donation $donation) => $donation->distance_km <= $near['radiusKm'])
            ->sortBy([['distance_km', 'asc'], ['id', 'desc']])
            ->values();

        $page = Paginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $donations->forPage($page, self::PER_PAGE)->values(),
            $donations->count(),
            self::PER_PAGE,
            $page,
            ['path' => Paginator::resolveCurrentPath(), 'query' => request()->query()],
        );
    }

    /** @return Builder<Donation> */
    private function available(): Builder
    {
        return Donation::query()
            ->where('status', DonationStatus::Available)
            ->where('expires_at', '>', now());
    }
}
