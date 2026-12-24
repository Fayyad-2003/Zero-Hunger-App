"use client";

import Form from "next/form";
import { useActionState } from "react";
import type { ClaimStatus } from "../../features/donations/types";
import {
  cancelClaimAction,
  confirmDeliveryAction,
  confirmPickupAction,
  type ClaimActionState,
} from "./actions";

type Props = { claimId: number; status: ClaimStatus };

export default function ClaimActions({ claimId, status }: Props) {
  if (status === "active") {
    return (
      <>
        <PickupForm claimId={claimId} />
        <CancelForm claimId={claimId} />
      </>
    );
  }

  if (status === "picked_up") return <DeliveryForm claimId={claimId} />;

  return null;
}

function PickupForm({ claimId }: { claimId: number }) {
  const [state, formAction, pending] = useActionState<
    ClaimActionState,
    FormData
  >(confirmPickupAction.bind(null, claimId), {});
  const id = `pickup-code-${claimId}`;
  const error = state.errors?.pickup_code?.[0];

  return (
    <Form action={formAction}>
      {state.message && !error && <p role="alert">{state.message}</p>}
      <label htmlFor={id}>رمز الاستلام من المتبرع</label>{" "}
      <input
        id={id}
        name="pickup_code"
        inputMode="numeric"
        autoComplete="one-time-code"
        pattern="\d{6}"
        maxLength={6}
        dir="ltr"
        aria-invalid={Boolean(error)}
        aria-describedby={error ? `${id}-error` : undefined}
        required
      />{" "}
      <button type="submit" disabled={pending}>
        {pending ? "جارٍ التأكيد…" : "تأكيد الاستلام"}
      </button>
      {error && (
        <p id={`${id}-error`} role="alert">
          {error}
        </p>
      )}
    </Form>
  );
}

function DeliveryForm({ claimId }: { claimId: number }) {
  const [state, formAction, pending] = useActionState<
    ClaimActionState,
    FormData
  >(confirmDeliveryAction.bind(null, claimId), {});
  const id = `notes-${claimId}`;

  return (
    <Form action={formAction}>
      {state.message && <p role="alert">{state.message}</p>}
      <label htmlFor={id}>ملاحظات التسليم (اختياري)</label>
      <br />
      <textarea id={id} name="notes" maxLength={1000} />
      <br />
      <button type="submit" disabled={pending}>
        {pending ? "جارٍ التأكيد…" : "تأكيد التسليم"}
      </button>
    </Form>
  );
}

function CancelForm({ claimId }: { claimId: number }) {
  const [state, formAction, pending] = useActionState<ClaimActionState>(
    cancelClaimAction.bind(null, claimId),
    {},
  );

  return (
    <Form
      action={formAction}
      onSubmit={(event) => {
        if (!window.confirm("إلغاء الحجز يعيد التبرع للقائمة. متأكد؟")) {
          event.preventDefault();
        }
      }}
    >
      {state.message && <p role="alert">{state.message}</p>}
      <button type="submit" disabled={pending}>
        {pending ? "جارٍ الإلغاء…" : "إلغاء الحجز"}
      </button>
    </Form>
  );
}
