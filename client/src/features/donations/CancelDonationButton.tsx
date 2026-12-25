"use client";

import Form from "next/form";
import { useActionState } from "react";
import {
  cancelDonationAction,
  type CancelDonationState,
} from "../../app/donations/[id]/actions";

export default function CancelDonationButton({
  donationId,
}: {
  donationId: number;
}) {
  const [state, formAction, pending] = useActionState<CancelDonationState>(
    cancelDonationAction.bind(null, donationId),
    {},
  );

  return (
    <Form
      action={formAction}
      onSubmit={(event) => {
        if (!window.confirm("سيُسحب التبرع من القائمة. متأكد؟")) {
          event.preventDefault();
        }
      }}
    >
      {state.message && <p role="alert">{state.message}</p>}
      <button type="submit" disabled={pending}>
        {pending ? "جارٍ الإلغاء…" : "إلغاء التبرع"}
      </button>
    </Form>
  );
}
