"use client";

import Form from "next/form";
import { useActionState } from "react";
import { FieldError, FormMessage } from "../../features/profile/FormMessage";
import type { FormState } from "../../features/profile/types";
import { updateProfileAction } from "./actions";

type Props = { name: string; phone: string | null };

export default function ProfileForm({ name, phone }: Props) {
  const [state, formAction, pending] = useActionState<FormState, FormData>(
    updateProfileAction,
    {},
  );
  const errors = state.errors ?? {};
  const values = state.values ?? { name, phone: phone ?? "" };

  return (
    <Form action={formAction}>
      <FormMessage state={state} />

      <p>
        <label htmlFor="name">الاسم</label>
        <br />
        <input
          id="name"
          name="name"
          autoComplete="name"
          maxLength={255}
          defaultValue={values.name}
          aria-invalid={Boolean(errors.name)}
          aria-describedby={errors.name ? "name-error" : undefined}
          required
        />
        <FieldError id="name" errors={errors.name} />
      </p>

      <p>
        <label htmlFor="phone">رقم الهاتف (اختياري)</label>
        <br />
        <input
          id="phone"
          name="phone"
          type="tel"
          autoComplete="tel"
          dir="ltr"
          maxLength={20}
          defaultValue={values.phone}
          aria-invalid={Boolean(errors.phone)}
          aria-describedby={errors.phone ? "phone-error" : undefined}
        />
        <FieldError id="phone" errors={errors.phone} />
      </p>

      <button type="submit" disabled={pending}>
        {pending ? "جارٍ الحفظ…" : "حفظ"}
      </button>
    </Form>
  );
}
