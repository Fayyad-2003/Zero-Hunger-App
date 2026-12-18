import {
  authRedirect,
  isSameOrigin,
} from "../../../features/auth/route-response";
import { startSession } from "../../../features/auth/session";

export async function POST(request: Request) {
  if (!isSameOrigin(request)) {
    return new Response(null, { status: 403 });
  }

  const form = await request.formData().catch(() => null);
  const status = await startSession(form);
  return authRedirect(
    status === "signed-in" ? "/dashboard" : `/login?error=${status}`,
  );
}
