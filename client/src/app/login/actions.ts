"use server";

import { redirect } from "next/navigation";
import { startSession } from "../../features/auth/session";

export async function loginAction(form: FormData) {
  const status = await startSession(form);
  redirect(status === "signed-in" ? "/dashboard" : `/login?error=${status}`);
}

