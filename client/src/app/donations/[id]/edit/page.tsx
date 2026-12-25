import Link from "next/link";
import { notFound, redirect } from "next/navigation";
import { getSessionUser } from "../../../../features/auth/session";
import { toRiyadhInputValue } from "../../../../lib";
import DonationForm from "../../new/DonationForm";
import { updateDonationAction } from "../actions";
import { getDonation, parseDonationId } from "../data";

export default async function EditDonationPage(
  props: PageProps<"/donations/[id]/edit">,
) {
  const { id: rawId } = await props.params;
  const id = parseDonationId(rawId);
  if (id === null) notFound();

  const [result, session] = await Promise.all([
    getDonation(id),
    getSessionUser(),
  ]);

  if (result.status === "unauthenticated") redirect("/login");
  if (result.status === "missing" || result.status === "forbidden") {
    notFound();
  }

  if (result.status !== "ok" || session.status !== "authenticated") {
    return (
      <main>
        <p role="alert">تعذّر تحميل التبرع. حاول مجددًا.</p>
      </main>
    );
  }

  const { donation } = result;

  if (donation.donor_id !== session.user.id) notFound();

  if (donation.status !== "available") {
    return (
      <main>
        <Link href={`/donations/${donation.id}`}>العودة إلى التبرع</Link>
        <p role="alert">لا يمكن تعديل التبرع بعد حجزه أو انتهائه.</p>
      </main>
    );
  }

  return (
    <main>
      <Link href={`/donations/${donation.id}`}>العودة إلى التبرع</Link>
      <h1>تعديل التبرع</h1>
      <DonationForm
        action={updateDonationAction.bind(null, donation.id)}
        initialValues={{
          title: donation.title,
          description: donation.description ?? "",
          quantity_kg: donation.quantity_kg,
          pickup_address: donation.pickup_address ?? "",
          latitude: donation.latitude ?? "",
          longitude: donation.longitude ?? "",
          expires_at: toRiyadhInputValue(donation.expires_at),
        }}
        submitLabel="حفظ التعديلات"
        pendingLabel="جارٍ الحفظ…"
      />
    </main>
  );
}
