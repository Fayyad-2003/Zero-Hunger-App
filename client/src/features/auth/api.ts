const apiBaseUrl = (
  process.env.API_BASE_URL || "http://127.0.0.1:8001/api/v1"
).replace(/\/+$/, "");

type TokenResult =
  | { status: "issued"; token: string; expires: Date }
  | { status: "invalid" | "limited" | "unavailable" };

type User = {
  id: number;
  name: string;
  email: string;
  role: string;
  /** The saved location, as decimal strings, when both halves are set. */
  location: { lat: string; lng: string } | null;
};

type UserResult =
  | { status: "authenticated"; user: User }
  | { status: "forbidden" | "unauthenticated" | "unavailable" };

function authRequest(
  path: "/login" | "/me" | "/logout" | "/register",
  init: RequestInit,
) {
  const headers = new Headers(init.headers);
  headers.set("Accept", "application/json");

  return fetch(`${apiBaseUrl}${path}`, {
    ...init,
    headers,
    cache: "no-store",
    redirect: "error",
    signal: AbortSignal.timeout(5000),
  }).catch(() => null);
}

export async function issueToken(credentials: {
  email: string;
  password: string;
}): Promise<TokenResult> {
  const response = await authRequest("/login", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(credentials),
  });

  if (response?.status === 422) return { status: "invalid" };
  if (response?.status === 429) return { status: "limited" };
  if (!response?.ok) return { status: "unavailable" };

  const payload = await response.json().catch(() => null);
  const { token, expires_at } = payload?.data ?? {};
  if (typeof token !== "string" || !token || typeof expires_at !== "string") {
    return { status: "unavailable" };
  }

  const expires = new Date(expires_at);
  if (!Number.isFinite(expires.getTime()) || expires.getTime() <= Date.now()) {
    return { status: "unavailable" };
  }

  return { status: "issued", token, expires };
}

export async function fetchUser(token: string): Promise<UserResult> {
  const response = await authRequest("/me", {
    headers: { Authorization: `Bearer ${token}` },
  });

  if (response?.status === 401) return { status: "unauthenticated" };
  if (response?.status === 403) return { status: "forbidden" };
  if (!response?.ok) return { status: "unavailable" };

  const payload = await response.json().catch(() => null);
  const { id, name, email, role, latitude, longitude } = payload?.data ?? {};
  if (
    typeof id !== "number" ||
    typeof name !== "string" ||
    typeof email !== "string" ||
    typeof role !== "string"
  ) {
    return { status: "unavailable" };
  }

  const location =
    typeof latitude === "string" && typeof longitude === "string"
      ? { lat: latitude, lng: longitude }
      : null;

  return {
    status: "authenticated",
    user: { id, name, email, role, location },
  };
}

export async function revokeToken(token: string) {
  const response = await authRequest("/logout", {
    method: "POST",
    headers: { Authorization: `Bearer ${token}` },
  });

  return response?.ok === true || response?.status === 401;
}

export type RegisterInput = {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
  role: string;
};

type RegisterResult =
  | { status: "created" }
  | { status: "invalid"; errors: Record<string, string[]> }
  | { status: "limited" | "unavailable" };

export async function registerAccount(
  input: RegisterInput,
): Promise<RegisterResult> {
  const response = await authRequest("/register", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(input),
  });

  if (response?.status === 201) return { status: "created" };
  if (response?.status === 429) return { status: "limited" };

  if (response?.status === 422) {
    const payload = await response.json().catch(() => null);
    return { status: "invalid", errors: payload?.errors ?? {} };
  }

  return { status: "unavailable" };
}
