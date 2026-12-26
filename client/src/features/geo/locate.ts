export type Position = { lat: number; lng: number };

/**
 * Asks the browser for the user's position. Needs a secure page
 * (https, or localhost while developing) and the user's permission.
 */
export function locate(): Promise<Position> {
  return new Promise((resolve, reject) => {
    if (!("geolocation" in navigator)) {
      reject(new Error("متصفحك لا يدعم تحديد الموقع."));
      return;
    }

    navigator.geolocation.getCurrentPosition(
      ({ coords }) =>
        resolve({
          lat: Number(coords.latitude.toFixed(6)),
          lng: Number(coords.longitude.toFixed(6)),
        }),
      (error) =>
        reject(
          new Error(
            error.code === error.PERMISSION_DENIED
              ? "لم يُسمح بالوصول إلى موقعك. فعّل الإذن من إعدادات المتصفح."
              : "تعذّر تحديد موقعك الآن. حاول مجددًا.",
          ),
        ),
      { enableHighAccuracy: false, timeout: 10_000, maximumAge: 60_000 },
    );
  });
}

/** Reads ?lat=&lng=&radius_km= from the page URL, or null if absent or bad. */
export function parseNear(params: {
  lat?: string | string[];
  lng?: string | string[];
  radius_km?: string | string[];
}): { lat: number; lng: number; radiusKm: number } | null {
  const lat = typeof params.lat === "string" ? Number(params.lat) : NaN;
  const lng = typeof params.lng === "string" ? Number(params.lng) : NaN;
  const radius =
    typeof params.radius_km === "string" ? Number(params.radius_km) : 10;

  if (
    !Number.isFinite(lat) ||
    !Number.isFinite(lng) ||
    Math.abs(lat) > 90 ||
    Math.abs(lng) > 180
  ) {
    return null;
  }

  const radiusKm = radiusOptions.includes(radius) ? radius : 10;
  return { lat, lng, radiusKm };
}

export const radiusOptions = [2, 5, 10, 25, 50];
