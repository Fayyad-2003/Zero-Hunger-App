import Link from "next/link";
import { notFound, redirect } from "next/navigation";
import { getSessionUser } from "../../../features/auth/session";
import CancelDonationButton from "../../../features/donations/CancelDonationButton";
import ClaimButton from "../../../features/donations/ClaimButton";
import { donationStatusLabels } from "../../../features/donations/types";
import { dateFormatter } from "../../../lib";
import { getDonation, parseDonationId } from "./data";

export default async function DonationPage(
  props: PageProps<"/donations/[id]">,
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
        <Link href="/donations">التبرعات المتاحة</Link>
      </main>
    );
  }

  const { donation } = result;
  const isAvailable = donation.status === "available";
  const isOwner = donation.donor_id === session.user.id;
  const isVolunteer = session.user.role === "volunteer";
  const volunteer = donation.active_claim?.volunteer;
  const deadline = isOwner ? donation.active_claim?.pickup_deadline : null;

  return (
    <main>
      <Link href={isOwner ? "/donations/mine" : "/donations"}>
        {isOwner ? "العودة إلى تبرعاتي" : "التبرعات المتاحة"}
      </Link>
      <h1>{donation.title}</h1>

      {donation.status && (
        <p>الحالة: {donationStatusLabels[donation.status]}</p>
      )}
      {donation.donor && !isOwner && <p>المتبرع: {donation.donor.name}</p>}
      {donation.description && <p>{donation.description}</p>}
      <p>
        الكمية <bdi>{donation.quantity_kg}</bdi> كجم
      </p>
      <p>
        ينتهي في{" "}
        <time dateTime={donation.expires_at}>
          {dateFormatter.format(new Date(donation.expires_at))}
        </time>
      </p>

      {donation.pickup_address ? (
        <p>عنوان الاستلام: {donation.pickup_address}</p>
      ) : (
        <p>يظهر عنوان الاستلام بعد حجز التبرع.</p>
      )}
      {donation.latitude && donation.longitude && (
        <p>
          <a
            href={`https://www.openstreetmap.org/?mlat=${donation.latitude}&mlon=${donation.longitude}#map=17/${donation.latitude}/${donation.longitude}`}
            target="_blank"
            rel="noopener noreferrer"
          >
            الموقع على الخريطة
          </a>
        </p>
      )}

      {isOwner && volunteer && <p>المتطوع: {volunteer.name}</p>}
      {deadline && (
        <p>
          مهلة الاستلام حتى{" "}
          <time dateTime={deadline}>
            {dateFormatter.format(new Date(deadline))}
          </time>
        </p>
      )}

      {isOwner && isAvailable && (
        <>
          <p>
            <Link href={`/donations/${donation.id}/edit`}>تعديل التبرع</Link>
          </p>
          <CancelDonationButton donationId={donation.id} />
        </>
      )}

      {isVolunteer && isAvailable && <ClaimButton donationId={donation.id} />}
    </main>
  );
}
