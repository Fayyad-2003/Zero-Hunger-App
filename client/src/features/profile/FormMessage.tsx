import type { FormState } from "./types";

/** Success is announced politely; an error interrupts. */
export function FormMessage({ state }: { state: FormState }) {
  if (!state.message) return null;
  return state.status === "saved" ? (
    <p role="status">{state.message}</p>
  ) : (
    <p role="alert">{state.message}</p>
  );
}

export function FieldError({ id, errors }: { id: string; errors?: string[] }) {
  if (!errors?.[0]) return null;
  return <p id={`${id}-error`}>{errors[0]}</p>;
}
