"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { apiMessage, apiRequest } from "../../lib";

export type ClaimActionState = {
  message?: string;
  errors?: Record<string, string[]>;
};

async function send(
  path: string,
  init: RequestInit,
  fallback: string,
): Promise<ClaimActionState> {
  const response = await apiRequest(path, init);

  if (response === "unauthenticated" || response?.status === 401) {
    redirect("/login");
  }

  if (response?.ok) {
    revalidatePath("/claims");
    revalidatePath("/donations");
    return {};
  }

  if (response?.status === 422) {
    const body = await response.json().catch(() => null);
    return { message: "راجع الحقل المحدد.", errors: body?.errors };
  }

  if (response?.status === 429) {
    return { message: "محاولات كثيرة. انتظر دقيقة ثم حاول مجددًا." };
  }

  if (response?.status === 403 || response?.status === 409) {
    revalidatePath("/claims");
    return { message: (await apiMessage(response)) ?? fallback };
  }

  return { message: fallback };
}

export async function confirmPickupAction(
  claimId: number,
  _previousState: ClaimActionState,
  form: FormData,
): Promise<ClaimActionState> {
  const code = form.get("pickup_code");

  return send(
    `/claims/${claimId}/pickup`,
    {
      method: "POST",
      body: JSON.stringify({
        pickup_code: typeof code === "string" ? code.trim() : "",
      }),
    },
    "تعذّر تأكيد الاستلام. حاول مجددًا.",
  );
}

export async function confirmDeliveryAction(
  claimId: number,
  _previousState: ClaimActionState,
  form: FormData,
): Promise<ClaimActionState> {
  const notes = form.get("notes");

  return send(
    `/claims/${claimId}/deliver`,
    {
      method: "POST",
      body: JSON.stringify({
        notes: typeof notes === "string" && notes.trim() ? notes.trim() : null,
      }),
    },
    "تعذّر تأكيد التسليم. حاول مجددًا.",
  );
}

export async function cancelClaimAction(
  claimId: number,
  _previousState: ClaimActionState,
): Promise<ClaimActionState> {
  return send(
    `/claims/${claimId}`,
    { method: "DELETE" },
    "تعذّر إلغاء الحجز. حاول مجددًا.",
  );
}
