import Link from "next/link";
import { redirect } from "next/navigation";
import { claimStatusLabels } from "../../features/donations/types";
import { dateFormatter } from "../../lib";
import ClaimActions from "./ClaimActions";
import { getClaims } from "./data";

type Props = {
  searchParams: Promise<{ page?: string | string[] }>;
};

export default async function ClaimsPage({ searchParams }: Props) {
  const { page: rawPage } = await searchParams;
  const parsedPage = typeof rawPage === "string" ? Number(rawPage) : 1;
  const page =
    Number.isSafeInteger(parsedPage) && parsedPage > 0 ? parsedPage : 1;

  const result = await getClaims(page);
  if (result.status === "unauthenticated") redirect("/login");

  if (result.status !== "ok") {
    return (
      <main>
        <h1>حجوزاتي</h1>
        <p role="alert">تعذّر تحميل الحجوزات. حاول مجددًا.</p>
        <Link href="/dashboard">العودة إلى حسابي</Link>
      </main>
    );
  }

  const { data: claims, current_page, last_page } = result.page;
  if (last_page > 0 && current_page > last_page) {
    redirect(`/claims?page=${last_page}`);
  }

  return (
    <main>
      <Link href="/dashboard">العودة إلى حسابي</Link>
      <h1>حجوزاتي</h1>

      {claims.length === 0 ? (
        <p>
          لا توجد حجوزات بعد. <Link href="/donations">تصفّح التبرعات</Link>
        </p>
      ) : (
        <ul>
          {claims.map((claim) => {
            const donation = claim.donation;

            return (
              <li key={claim.id}>
                <h2>{donation?.title ?? `تبرع رقم ${claim.donation_id}`}</h2>
                <p>الحالة: {claimStatusLabels[claim.status]}</p>
                {claim.pickup_deadline && (
                  <p>
                    استلم قبل{" "}
                    <time dateTime={claim.pickup_deadline}>
                      {dateFormatter.format(new Date(claim.pickup_deadline))}
                    </time>
                    ، وإلا يُلغى الحجز تلقائيًا ويعود التبرع للقائمة.
                  </p>
                )}
                {claim.cancel_reason === "timeout" && (
                  <p>أُلغي هذا الحجز تلقائيًا لانتهاء مهلة الاستلام.</p>
                )}
                {donation && (
                  <>
                    <p>
                      الكمية <bdi>{donation.quantity_kg}</bdi> كجم
                    </p>
                    {donation.pickup_address && (
                      <p>عنوان الاستلام: {donation.pickup_address}</p>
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
                    {claim.status === "active" && (
                      <p>
                        ينتهي في{" "}
                        <time dateTime={donation.expires_at}>
                          {dateFormatter.format(new Date(donation.expires_at))}
                        </time>
                      </p>
                    )}
                  </>
                )}
                {claim.notes && <p>ملاحظاتك: {claim.notes}</p>}
                <ClaimActions claimId={claim.id} status={claim.status} />
              </li>
            );
          })}
        </ul>
      )}

      {last_page > 1 && (
        <nav aria-label="صفحات الحجوزات">
          {current_page > 1 && (
            <Link href={`/claims?page=${current_page - 1}`}>السابقة</Link>
          )}
          <span>
            {" "}
            الصفحة {current_page} من {last_page}{" "}
          </span>
          {current_page < last_page && (
            <Link href={`/claims?page=${current_page + 1}`}>التالية</Link>
          )}
        </nav>
      )}
    </main>
  );
}
