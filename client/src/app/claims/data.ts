import { apiRequest, type Page } from "../../lib";
import type { Claim } from "../../features/donations/types";

type Result =
  | { status: "ok"; page: Page<Claim> }
  | { status: "unauthenticated" | "unavailable" };

export async function getClaims(page: number): Promise<Result> {
  const response = await apiRequest(`/claims?page=${page}`);

  if (response === "unauthenticated" || response?.status === 401) {
    return { status: "unauthenticated" };
  }
  if (!response?.ok) return { status: "unavailable" };

  const data: Page<Claim> | null = await response.json().catch(() => null);
  return data ? { status: "ok", page: data } : { status: "unavailable" };
}
