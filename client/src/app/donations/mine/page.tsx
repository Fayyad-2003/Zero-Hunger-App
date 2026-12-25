import Link from "next/link";
import { redirect } from "next/navigation";
import { donationStatusLabels } from "../../../features/donations/types";
import { dateFormatter } from "../../../lib";
import { getMyDonations, getPickupCode } from "./data";

type Props = {
  searchParams: Promise<{ page?: string | string[] }>;
};

export default async function MyDonationsPage({ searchParams }: Props) {
  const { page: rawPage } = await searchParams;
  const parsedPage = typeof rawPage === "string" ? Number(rawPage) : 1;
  const page =
    Number.isSafeInteger(parsedPage) && parsedPage > 0 ? parsedPage : 1;

  const result = await getMyDonations(page);
  if (result.status === "unauthenticated") redirect("/login");

  if (result.status !== "ok") {
    return (
      <main>
        <h1>تبرعاتي</h1>
        <p role="alert">تعذّر تحميل تبرعاتك. حاول مجددًا.</p>
        <Link href="/dashboard">العودة إلى حسابي</Link>
      </main>
    );
  }

  const { data: donations, current_page, last_page } = result.page;
  if (last_page > 0 && current_page > last_page) {
    redirect(`/donations/mine?page=${last_page}`);
  }

  // At most 15 per page, fetched in parallel, and only for reserved ones.
  const codes = new Map(
    await Promise.all(
      donations
        .filter((donation) => donation.status === "reserved")
        .map(
          async (donation) =>
            [donation.id, await getPickupCode(donation.id)] as const,
        ),
    ),
  );

  return (
    <main>
      <Link href="/dashboard">العودة إلى حسابي</Link>
      <h1>تبرعاتي</h1>
      <p>
        <Link href="/donations/new">نشر تبرع جديد</Link>
      </p>

      {donations.length === 0 ? (
        <p>لم تنشر أي تبرع بعد.</p>
      ) : (
        <ul>
          {donations.map((donation) => {
            const code = codes.get(donation.id);
            const volunteer = donation.active_claim?.volunteer;
            const deadline = donation.active_claim?.pickup_deadline;

            return (
              <li key={donation.id}>
                <h2>
                  <Link href={`/donations/${donation.id}`}>
                    {donation.title}
                  </Link>
                </h2>
                {donation.status && (
                  <p>الحالة: {donationStatusLabels[donation.status]}</p>
                )}
                <p>
                  الكمية <bdi>{donation.quantity_kg}</bdi> كجم
                </p>
                <p>
                  ينتهي في{" "}
                  <time dateTime={donation.expires_at}>
                    {dateFormatter.format(new Date(donation.expires_at))}
                  </time>
                </p>
                {volunteer && <p>المتطوع: {volunteer.name}</p>}
                {deadline && (
                  <p>
                    مهلة الاستلام حتى{" "}
                    <time dateTime={deadline}>
                      {dateFormatter.format(new Date(deadline))}
                    </time>
                  </p>
                )}
                {code && (
                  <p>
                    رمز الاستلام:{" "}
                    <strong dir="ltr" style={{ letterSpacing: "0.3em" }}>
                      {code}
                    </strong>
                    <br />
                    <small>أعطِ هذا الرمز للمتطوع عند وصوله فقط.</small>
                  </p>
                )}
              </li>
            );
          })}
        </ul>
      )}

      {last_page > 1 && (
        <nav aria-label="صفحات تبرعاتي">
          {current_page > 1 && (
            <Link href={`/donations/mine?page=${current_page - 1}`}>
              السابقة
            </Link>
          )}
          <span>
            {" "}
            الصفحة {current_page} من {last_page}{" "}
          </span>
          {current_page < last_page && (
            <Link href={`/donations/mine?page=${current_page + 1}`}>
              التالية
            </Link>
          )}
        </nav>
      )}
    </main>
  );
}
