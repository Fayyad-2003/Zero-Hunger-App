"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import type { DonationFormState } from "../../../features/donations/types";
import { apiMessage, apiRequest } from "../../../lib";

const fields = [
  "title",
  "description",
  "quantity_kg",
  "pickup_address",
  "latitude",
  "longitude",
  "expires_at",
] as const;

export async function updateDonationAction(
  donationId: number,
  _previousState: DonationFormState,
  form: FormData,
): Promise<DonationFormState> {
  const values: Record<string, string> = {};
  for (const field of fields) {
    const value = form.get(field);
    values[field] = typeof value === "string" ? value.trim() : "";
  }

  const response = await apiRequest(`/donations/${donationId}`, {
    method: "PATCH",
    body: JSON.stringify({
      ...values,
      description: values.description || null,
      expires_at: values.expires_at ? `${values.expires_at}+03:00` : "",
    }),
  });

  if (response === "unauthenticated" || response?.status === 401) {
    redirect("/login");
  }

  if (response?.status === 422) {
    const body = await response.json().catch(() => null);
    return {
      message: "راجع الحقول المحددة وحاول مجددًا.",
      errors: body?.errors,
      values,
    };
  }

  if (response?.status === 403 || response?.status === 409) {
    return {
      message: "لا يمكن تعديل هذا التبرع، فربما حُجز للتو.",
      values,
    };
  }

  if (!response?.ok) {
    return { message: "تعذّر حفظ التعديلات. حاول مجددًا.", values };
  }

  revalidatePath("/donations");
  revalidatePath("/donations/mine");
  redirect(`/donations/${donationId}`);
}

export type CancelDonationState = { message?: string };

export async function cancelDonationAction(
  donationId: number,
  _previousState: CancelDonationState,
): Promise<CancelDonationState> {
  const response = await apiRequest(`/donations/${donationId}`, {
    method: "DELETE",
  });

  if (response === "unauthenticated" || response?.status === 401) {
    redirect("/login");
  }

  if (response?.status === 403 || response?.status === 409) {
    revalidatePath(`/donations/${donationId}`);
    return {
      message:
        (await apiMessage(response)) ?? "لا يمكن إلغاء هذا التبرع بعد حجزه.",
    };
  }

  if (!response?.ok) {
    return { message: "تعذّر إلغاء التبرع. حاول مجددًا." };
  }

  revalidatePath("/donations");
  revalidatePath("/donations/mine");
  redirect("/donations/mine");
}
