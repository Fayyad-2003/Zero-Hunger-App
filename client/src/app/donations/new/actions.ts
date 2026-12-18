"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { createDonation } from "./data";

type FormState = {
  message?: string;
  errors?: Record<string, string[]>;
  values?: Record<string, string>;
};

export async function publishDonation(
  _previousState: FormState,
  form: FormData,
): Promise<FormState> {
  const read = (name: string) => {
    const value = form.get(name);
    return typeof value === "string" ? value.trim() : "";
  };

  const values = {
    title: read("title"),
    description: read("description"),
    quantity_kg: read("quantity_kg"),
    pickup_address: read("pickup_address"),
    latitude: read("latitude"),
    longitude: read("longitude"),
    expires_at: read("expires_at"),
  };

  const response = await createDonation({
    ...values,
    expires_at: values.expires_at ? `${values.expires_at}+03:00` : "",
  }).catch(() => undefined);

  if (response === null || response?.status === 401) redirect("/login");

  if (response?.status === 403) {
    return { message: "نشر التبرعات متاح لحسابات المتبرعين.", values };
  }

  if (response?.status === 422) {
    const body = await response.json().catch(() => null);

    return {
      message: "راجع الحقول المحددة وحاول مجددًا.",
      errors: body?.errors,
      values,
    };
  }

  if (response?.status !== 201) {
    return { message: "تعذّر نشر التبرع حاليًا. حاول مجددًا.", values };
  }

  revalidatePath("/donations");
  redirect("/donations");
}
