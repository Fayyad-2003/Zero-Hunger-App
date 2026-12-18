import { cookies } from "next/headers";
import { fetchUser, issueToken, revokeToken } from "./api";

export const appOrigin = new URL(
  process.env.APP_ORIGIN || "http://127.0.0.1:3001",
).origin;

const cookieName = "zerohunger_session";
const cookieOptions = {
  httpOnly: true,
  sameSite: "lax",
  secure: appOrigin.startsWith("https://"),
  path: "/",
} as const;

export async function startSession(
  form: FormData | null,
): Promise<"signed-in" | "invalid" | "limited" | "unavailable"> {
  const email = form?.get("email");
  const password = form?.get("password");

  if (
    typeof email !== "string" ||
    typeof password !== "string" ||
    !email ||
    !password
  ) {
    return "invalid";
  }

  const result = await issueToken({ email, password });
  if (result.status !== "issued") return result.status;

  const cookieStore = await cookies();
  cookieStore.set(cookieName, result.token, {
    ...cookieOptions,
    expires: result.expires,
  });
  return "signed-in";
}

export async function getSessionUser() {
  const cookieStore = await cookies();
  const token = cookieStore.get(cookieName)?.value;

  if (!token) return { status: "unauthenticated" } as const;
  return fetchUser(token);
}

export async function endSession() {
  const cookieStore = await cookies();
  const token = cookieStore.get(cookieName)?.value;

  if (token && !(await revokeToken(token))) return false;

  cookieStore.set(cookieName, "", { ...cookieOptions, maxAge: 0 });
  return true;
}

export async function getSessionToken() {
  return (await cookies()).get(cookieName)?.value;
}
