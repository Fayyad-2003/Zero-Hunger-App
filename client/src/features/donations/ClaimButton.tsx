"use client";

import Form from "next/form";
import { useActionState } from "react";
import {
  claimDonationAction,
  type ClaimState,
} from "../../app/donations/actions";

export default function ClaimButton({ donationId }: { donationId: number }) {
  const [state, formAction, pending] = useActionState<ClaimState>(
    claimDonationAction.bind(null, donationId),
    {},
  );
  return (
    <Form action={formAction}>
      {state.message && <p role="alert">{state.message}</p>}
      <button type="submit" disabled={pending}>
        {pending ? "جارٍ الحجز…" : "احجز هذا التبرع"}
      </button>
    </Form>
  );
}
