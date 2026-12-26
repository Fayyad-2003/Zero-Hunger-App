"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import type { FormState } from "../../features/profile/types";
import { apiRequest } from "../../lib";

function read(form: FormData, name: string) {
  const value = form.get(name);
  return typeof value === "string" ? value : "";
}

export async function updateProfileAction(
  _previousState: FormState,
  form: FormData,
): Promise<FormState> {
  const values = {
    name: read(form, "name").trim(),
    phone: read(form, "phone").trim(),
    latitude: read(form, "latitude").trim(),
    longitude: read(form, "longitude").trim(),
  };

  const response = await apiRequest("/profile", {
    method: "PATCH",
    body: JSON.stringify(values),
  });

  if (response === "unauthenticated" || response?.status === 401) {
    redirect("/login");
  }

  if (response?.status === 422) {
    const body = await response.json().catch(() => null);
    return {
      status: "error",
      message: "راجع الحقول المحددة وحاول مجددًا.",
      errors: body?.errors,
      values,
    };
  }

  if (!response?.ok) {
    return {
      status: "error",
      message: "تعذّر حفظ التعديلات. حاول مجددًا.",
      values,
    };
  }

  revalidatePath("/profile");
  revalidatePath("/dashboard");
  return { status: "saved", message: "تم حفظ التعديلات.", values };
}

export async function updatePasswordAction(
  _previousState: FormState,
  form: FormData,
): Promise<FormState> {
  // Passwords are sent on and never returned to the browser.
  const response = await apiRequest("/profile/password", {
    method: "PUT",
    body: JSON.stringify({
      current_password: read(form, "current_password"),
      password: read(form, "password"),
      password_confirmation: read(form, "password_confirmation"),
    }),
  });

  if (response === "unauthenticated" || response?.status === 401) {
    redirect("/login");
  }

  if (response?.status === 422) {
    const body = await response.json().catch(() => null);
    return {
      status: "error",
      message: "تعذّر تغيير كلمة المرور. راجع الحقول المحددة.",
      errors: body?.errors,
    };
  }

  if (response?.status === 429) {
    return {
      status: "error",
      message: "محاولات كثيرة. انتظر دقيقة ثم حاول مجددًا.",
    };
  }

  if (response?.status !== 204) {
    return { status: "error", message: "تعذّر تغيير كلمة المرور. حاول مجددًا." };
  }

  return {
    status: "saved",
    message: "تم تغيير كلمة المرور، وسُجّل الخروج من الأجهزة الأخرى.",
  };
}
