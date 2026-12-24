import { apiRequest, type Page } from "../../../lib";
import type { Donation } from "../../../features/donations/types";

type Result =
  | { status: "ok"; page: Page<Donation> }
  | { status: "unauthenticated" | "unavailable" };

export async function getMyDonations(page: number): Promise<Result> {
  const response = await apiRequest(`/my-donations?page=${page}`);

  if (response === "unauthenticated" || response?.status === 401) {
    return { status: "unauthenticated" };
  }
  if (!response?.ok) return { status: "unavailable" };

  const data: Page<Donation> | null = await response.json().catch(() => null);
  return data ? { status: "ok", page: data } : { status: "unavailable" };
}

/** Only the donation's owner gets a code, and only while pickup is pending. */
export async function getPickupCode(donationId: number) {
  const response = await apiRequest(`/donations/${donationId}/pickup-code`);
  if (response === "unauthenticated" || !response?.ok) return null;

  const body = await response.json().catch(() => null);
  const code = body?.data?.pickup_code;
  return typeof code === "string" ? code : null;
}
