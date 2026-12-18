import {
  authRedirect,
  isSameOrigin,
} from "../../../features/auth/route-response";
import { endSession } from "../../../features/auth/session";

export async function POST(request: Request) {
  if (!isSameOrigin(request)) {
    return new Response(null, { status: 403 });
  }

  return authRedirect((await endSession()) ? "/login" : "/dashboard?error=logout");
}
