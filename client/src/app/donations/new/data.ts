import { getSessionToken } from "../../../features/auth/session";

type DonationInput = {
  title: string;
  description: string;
  quantity_kg: string;
  pickup_address: string;
  latitude: string;
  longitude: string;
  expires_at: string;
};

export async function createDonation(input: DonationInput) {
  const token = await getSessionToken();
  if (!token) return null;

  const baseUrl = (
    process.env.API_BASE_URL || "http://127.0.0.1:8001/api/v1"
  ).replace(/\/+$/, "");

  return fetch(`${baseUrl}/donations`, {
    method: "POST",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      Authorization: `Bearer ${token}`,
    },
    body: JSON.stringify(input),
    cache: "no-store",
    redirect: "error",
    signal: AbortSignal.timeout(5000),
  });
}
