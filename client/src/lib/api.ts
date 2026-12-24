import { getSessionToken } from "../features/auth/session";

const apiBaseUrl = (
  process.env.API_BASE_URL || "http://127.0.0.1:8001/api/v1"
).replace(/\/+$/, "");

/**
 * Calls Laravel with the signed-in user's token.
 * Returns "unauthenticated" when there is no session cookie,
 * and null when the API could not be reached.
 */
export async function apiRequest(
  path: string,
  init: RequestInit = {},
): Promise<Response | "unauthenticated" | null> {
  const token = await getSessionToken();
  if (!token) return "unauthenticated";

  const headers = new Headers(init.headers);
  headers.set("Accept", "application/json");
  headers.set("Authorization", `Bearer ${token}`);
  if (init.body) headers.set("Content-Type", "application/json");

  return fetch(`${apiBaseUrl}${path}`, {
    ...init,
    headers,
    cache: "no-store",
    redirect: "error",
    signal: AbortSignal.timeout(5000),
  }).catch(() => null);
}

/** Reads Laravel's {"message": "..."} body, if any. */
export async function apiMessage(response: Response) {
  const body = await response.json().catch(() => null);
  return typeof body?.message === "string" ? body.message : undefined;
}

export type Page<T> = {
  data: T[];
  current_page: number;
  last_page: number;
  total: number;
};
