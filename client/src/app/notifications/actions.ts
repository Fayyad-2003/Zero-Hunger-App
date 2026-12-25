"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { apiRequest } from "../../lib";

/** Marks one notification read, then opens the page it is about. */
export async function openNotificationAction(id: string, href: string) {
  // Only follow links we build ourselves, never an arbitrary URL.
  const safeHref = /^\/(claims|donations\/\d+)$/.test(href)
    ? href
    : "/notifications";

  const response = await apiRequest(
    `/notifications/${encodeURIComponent(id)}/read`,
    { method: "POST" },
  );
  if (response === "unauthenticated" || response?.status === 401) {
    redirect("/login");
  }

  revalidatePath("/notifications");
  revalidatePath("/dashboard");
  redirect(safeHref);
}

export async function markAllReadAction() {
  const response = await apiRequest("/notifications/read-all", {
    method: "POST",
  });
  if (response === "unauthenticated" || response?.status === 401) {
    redirect("/login");
  }

  revalidatePath("/notifications");
  revalidatePath("/dashboard");
}
