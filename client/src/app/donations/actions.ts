"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { apiMessage, apiRequest } from "../../lib";

export type ClaimState = { message?: string };

export async function claimDonationAction(
  donationId: number,
  _previousState: ClaimState,
): Promise<ClaimState> {
  const response = await apiRequest(`/donations/${donationId}/claim`, {
    method: "POST",
  });

  if (response === "unauthenticated" || response?.status === 401) {
    redirect("/login");
  }

  if (response?.status === 403) {
    return { message: "حجز التبرعات متاح لحسابات المتطوعين." };
  }

  if (response?.status === 409) {
    revalidatePath("/donations");
    return {
      message: (await apiMessage(response)) ?? "هذا التبرع لم يعد متاحًا.",
    };
  }

  if (response?.status !== 201) {
    return { message: "تعذّر حجز التبرع حاليًا. حاول مجددًا." };
  }

  revalidatePath("/donations");
  revalidatePath("/claims");
  redirect("/claims");
}
