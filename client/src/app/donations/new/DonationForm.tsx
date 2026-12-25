"use client";

import Form from "next/form";
import { useActionState, useState } from "react";
import type { DonationFormState } from "../../../features/donations/types";

type Field = {
  name: string;
  label: string;
  type: "text" | "number" | "datetime-local";
  min?: number;
  max?: number;
  step?: number;
  maxLength?: number;
};

const fields: Field[] = [
  { name: "title", label: "عنوان التبرع", type: "text", maxLength: 255 },
  {
    name: "quantity_kg",
    label: "الكمية بالكيلوغرام",
    type: "number",
    min: 0.01,
    max: 99999.99,
    step: 0.01,
  },
  {
    name: "pickup_address",
    label: "عنوان الاستلام",
    type: "text",
    maxLength: 255,
  },
  {
    name: "latitude",
    label: "خط العرض",
    type: "number",
    min: -90,
    max: 90,
    step: 0.000001,
  },
  {
    name: "longitude",
    label: "خط الطول",
    type: "number",
    min: -180,
    max: 180,
    step: 0.000001,
  },
  {
    name: "expires_at",
    label: "وقت انتهاء الصلاحية بتوقيت الرياض",
    type: "datetime-local",
  },
];

type Props = {
  action: (
    state: DonationFormState,
    form: FormData,
  ) => Promise<DonationFormState>;
  initialValues?: Record<string, string>;
  submitLabel?: string;
  pendingLabel?: string;
};

export default function DonationForm({
  action,
  initialValues = {},
  submitLabel = "نشر التبرع",
  pendingLabel = "جارٍ نشر التبرع…",
}: Props) {
  const [state, formAction, pending] = useActionState(action, {});
  const [values, setValues] = useState<Record<string, string>>(initialValues);

  function update(name: string, value: string) {
    setValues((current) => ({ ...current, [name]: value }));
  }

  const descriptionError = state.errors?.description?.[0];

  return (
    <Form action={formAction}>
      {state.message && <p role="alert">{state.message}</p>}

      {fields.map(({ name, label, ...inputProps }) => {
        const error = state.errors?.[name]?.[0];

        return (
          <div key={name}>
            <label htmlFor={name}>{label}</label>
            <input
              {...inputProps}
              id={name}
              name={name}
              value={values[name] ?? state.values?.[name] ?? ""}
              onChange={(event) => update(name, event.currentTarget.value)}
              aria-invalid={Boolean(error)}
              aria-describedby={error ? `${name}-error` : undefined}
              required
            />
            {error && <p id={`${name}-error`}>{error}</p>}
          </div>
        );
      })}

      <div>
        <label htmlFor="description">الوصف (اختياري)</label>
        <textarea
          id="description"
          name="description"
          maxLength={2000}
          value={values.description ?? state.values?.description ?? ""}
          onChange={(event) => update("description", event.currentTarget.value)}
          aria-invalid={Boolean(descriptionError)}
          aria-describedby={descriptionError ? "description-error" : undefined}
        />
        {descriptionError && <p id="description-error">{descriptionError}</p>}
      </div>

      <button type="submit" disabled={pending}>
        {pending ? pendingLabel : submitLabel}
      </button>
    </Form>
  );
}
