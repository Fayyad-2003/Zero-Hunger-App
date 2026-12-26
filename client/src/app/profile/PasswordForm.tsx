"use client";

import Form from "next/form";
import { useActionState } from "react";
import { FieldError, FormMessage } from "../../features/profile/FormMessage";
import type { FormState } from "../../features/profile/types";
import { updatePasswordAction } from "./actions";

export default function PasswordForm() {
  const [state, formAction, pending] = useActionState<FormState, FormData>(
    updatePasswordAction,
    {},
  );
  const errors = state.errors ?? {};

  return (
    // React empties the fields after each submit, so no password stays on screen.
    <Form action={formAction}>
      <FormMessage state={state} />

      <p>
        <label htmlFor="current_password">كلمة المرور الحالية</label>
        <br />
        <input
          id="current_password"
          name="current_password"
          type="password"
          autoComplete="current-password"
          aria-invalid={Boolean(errors.current_password)}
          aria-describedby={
            errors.current_password ? "current_password-error" : undefined
          }
          required
        />
        <FieldError id="current_password" errors={errors.current_password} />
      </p>

      <p>
        <label htmlFor="password">
          كلمة المرور الجديدة (12 حرفًا على الأقل)
        </label>
        <br />
        <input
          id="password"
          name="password"
          type="password"
          autoComplete="new-password"
          minLength={12}
          aria-invalid={Boolean(errors.password)}
          aria-describedby={errors.password ? "password-error" : undefined}
          required
        />
        <FieldError id="password" errors={errors.password} />
      </p>

      <p>
        <label htmlFor="password_confirmation">تأكيد كلمة المرور الجديدة</label>
        <br />
        <input
          id="password_confirmation"
          name="password_confirmation"
          type="password"
          autoComplete="new-password"
          minLength={12}
          required
        />
      </p>

      <button type="submit" disabled={pending}>
        {pending ? "جارٍ التغيير…" : "تغيير كلمة المرور"}
      </button>
    </Form>
  );
}
