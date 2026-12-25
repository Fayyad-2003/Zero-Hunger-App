import type { Donation } from "../../../features/donations/types";
import { apiRequest } from "../../../lib";

type Result =
  | { status: "ok"; donation: Donation }
  | { status: "unauthenticated" | "forbidden" | "missing" | "unavailable" };

export async function getDonation(id: number): Promise<Result> {
  const response = await apiRequest(`/donations/${id}`);

  if (response === "unauthenticated" || response?.status === 401) {
    return { status: "unauthenticated" };
  }
  if (response?.status === 403) return { status: "forbidden" };
  if (response?.status === 404) return { status: "missing" };
  if (!response?.ok) return { status: "unavailable" };

  const body = await response.json().catch(() => null);
  return body?.data
    ? { status: "ok", donation: body.data }
    : { status: "unavailable" };
}

/** Route params are strings; only positive integers are valid ids. */
export function parseDonationId(raw: string) {
  const id = Number(raw);
  return Number.isSafeInteger(id) && id > 0 ? id : null;
}
