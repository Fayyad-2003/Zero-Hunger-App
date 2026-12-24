"use client";

import Form from "next/form";
import { useActionState } from "react";
import { registerAction, type RegisterState } from "./actions";

const roleOptions = [
  { value: "donor", label: "متبرع (مطعم، مخبز، متجر…)" },
  { value: "volunteer", label: "متطوع لنقل التبرعات" },
  { value: "recipient", label: "جهة مستفيدة" },
];

function FieldError({ id, errors }: { id: string; errors?: string[] }) {
  if (!errors?.[0]) return null;
  return <p id={`${id}-error`}>{errors[0]}</p>;
}

export default function RegisterForm() {
  const [state, formAction, pending] = useActionState<RegisterState, FormData>(
    registerAction,
    {},
  );
  const errors = state.errors ?? {};
  const describedBy = (name: string) =>
    errors[name] ? `${name}-error` : undefined;

  return (
    <Form action={formAction}>
      {state.message && <p role="alert">{state.message}</p>}

      <p>
        <label htmlFor="name">الاسم</label>
        <br />
        <input
          id="name"
          name="name"
          autoComplete="name"
          maxLength={255}
          defaultValue={state.values?.name}
          aria-invalid={Boolean(errors.name)}
          aria-describedby={describedBy("name")}
          required
        />
        <FieldError id="name" errors={errors.name} />
      </p>

      <p>
        <label htmlFor="email">البريد الإلكتروني</label>
        <br />
        <input
          id="email"
          name="email"
          type="email"
          autoComplete="username"
          dir="ltr"
          maxLength={255}
          defaultValue={state.values?.email}
          aria-invalid={Boolean(errors.email)}
          aria-describedby={describedBy("email")}
          required
        />
        <FieldError id="email" errors={errors.email} />
      </p>

      <p>
        <label htmlFor="password">كلمة المرور (12 حرفًا على الأقل)</label>
        <br />
        <input
          id="password"
          name="password"
          type="password"
          autoComplete="new-password"
          minLength={12}
          aria-invalid={Boolean(errors.password)}
          aria-describedby={describedBy("password")}
          required
        />
        <FieldError id="password" errors={errors.password} />
      </p>

      <p>
        <label htmlFor="password_confirmation">تأكيد كلمة المرور</label>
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

      <fieldset aria-describedby={describedBy("role")}>
        <legend>نوع الحساب</legend>
        {roleOptions.map((option) => (
          <p key={option.value}>
            <input
              id={`role-${option.value}`}
              type="radio"
              name="role"
              value={option.value}
              defaultChecked={state.values?.role === option.value}
              required
            />{" "}
            <label htmlFor={`role-${option.value}`}>{option.label}</label>
          </p>
        ))}
        <FieldError id="role" errors={errors.role} />
      </fieldset>

      <button type="submit" disabled={pending}>
        {pending ? "جارٍ إنشاء الحساب…" : "إنشاء الحساب"}
      </button>
    </Form>
  );
}
