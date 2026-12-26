import { apiRequest } from "../../lib";
import type { Profile } from "./types";

type ProfileResult =
  | { status: "ok"; profile: Profile }
  | { status: "unauthenticated" | "unavailable" };

export async function getProfile(): Promise<ProfileResult> {
  const response = await apiRequest("/profile");

  if (response === "unauthenticated" || response?.status === 401) {
    return { status: "unauthenticated" };
  }
  if (!response?.ok) return { status: "unavailable" };

  const body = await response.json().catch(() => null);
  const profile = body?.data;
  if (typeof profile?.user?.id !== "number" || !profile?.stats) {
    return { status: "unavailable" };
  }

  return { status: "ok", profile };
}
