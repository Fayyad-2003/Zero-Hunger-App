import { NextResponse } from "next/server";
import { appOrigin } from "./session";

export function isSameOrigin(request: Request) {
  return request.headers.get("origin") === appOrigin;
}

export function authRedirect(path: string) {
  const response = NextResponse.redirect(new URL(path, appOrigin), 303);
  response.headers.set("Cache-Control", "no-store");
  return response;
}
