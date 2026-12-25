import { apiRequest, type Page } from "../../lib";
import type { AppNotification } from "./types";

type ListResult =
  | { status: "ok"; page: Page<AppNotification> }
  | { status: "unauthenticated" | "unavailable" };

export async function getNotifications(page: number): Promise<ListResult> {
  const response = await apiRequest(`/notifications?page=${page}`);

  if (response === "unauthenticated" || response?.status === 401) {
    return { status: "unauthenticated" };
  }
  if (!response?.ok) return { status: "unavailable" };

  const data: Page<AppNotification> | null = await response
    .json()
    .catch(() => null);
  return data ? { status: "ok", page: data } : { status: "unavailable" };
}

/** Returns null when the count could not be loaded. */
export async function getUnreadCount(): Promise<number | null> {
  const response = await apiRequest("/notifications/unread-count");
  if (response === "unauthenticated" || !response?.ok) return null;

  const body = await response.json().catch(() => null);
  const count = body?.data?.count;
  return typeof count === "number" ? count : null;
}
