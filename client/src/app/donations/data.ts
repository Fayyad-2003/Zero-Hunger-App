import { getSessionToken } from "../../features/auth/session";

type Donation = {
  id: number;
  title: string;
  description: string | null;
  quantity_kg: string;
  expires_at: string;
  /** Present only in a nearby search, measured to an approximate point. */
  distance_km?: number;
};

type DonationPage = {
  data: Donation[];
  current_page: number;
  last_page: number;
};

type Result =
  | { status: "ok"; page: DonationPage }
  | { status: "unauthenticated" | "unavailable" };

export async function getDonations(
  page: number,
  near: { lat: number; lng: number; radiusKm: number } | null = null,
): Promise<Result> {
  const token = await getSessionToken();
  if (!token) return { status: "unauthenticated" };

  const baseUrl = (
    process.env.API_BASE_URL || "http://127.0.0.1:8001/api/v1"
  ).replace(/\/+$/, "");

  try {
    const url = new URL(`${baseUrl}/donations`);
    url.searchParams.set("page", String(page));
    if (near) {
      url.searchParams.set("lat", String(near.lat));
      url.searchParams.set("lng", String(near.lng));
      url.searchParams.set("radius_km", String(near.radiusKm));
    }

    const response = await fetch(url, {
      headers: {
        Accept: "application/json",
        Authorization: `Bearer ${token}`,
      },
      cache: "no-store",
      redirect: "error",
      signal: AbortSignal.timeout(5000),
    });

    if (response.status === 401) return { status: "unauthenticated" };
    if (!response.ok) return { status: "unavailable" };

    const data: DonationPage = await response.json();
    return { status: "ok", page: data };
  } catch {
    return { status: "unavailable" };
  }
}
