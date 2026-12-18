"use server";

import { redirect } from "next/navigation";
import { endSession } from "../../features/auth/session";

export async function logoutAction() {
  redirect((await endSession()) ? "/login" : "/dashboard?error=logout");
}
