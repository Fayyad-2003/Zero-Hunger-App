import Link from "next/link";
import { redirect } from "next/navigation";
import { getSessionUser } from "../../features/auth/session";
import ClaimButton from "../../features/donations/ClaimButton";
import NearbySearch from "../../features/donations/NearbySearch";
import { parseNear } from "../../features/geo/locate";
import { dateFormatter } from "../../lib";
import { getDonations } from "./data";

type Props = {
  searchParams: Promise<{
    page?: string | string[];
    lat?: string | string[];
    lng?: string | string[];
    radius_km?: string | string[];
  }>;
};

const distanceFormatter = new Intl.NumberFormat("ar-SA", {
  maximumFractionDigits: 1,
});

export default async function DonationsPage({ searchParams }: Props) {
  const params = await searchParams;
  const rawPage = params.page;
  const near = parseNear(params);
  const parsedPage = typeof rawPage === "string" ? Number(rawPage) : 1;
  const page =
    Number.isSafeInteger(parsedPage) && parsedPage > 0 ? parsedPage : 1;

  const [result, session] = await Promise.all([
    getDonations(page, near),
    getSessionUser(),
  ]);
  const savedLocation =
    session.status === "authenticated" ? session.user.location : null;
  const isVolunteer =
    session.status === "authenticated" && session.user.role === "volunteer";

  if (result.status === "unauthenticated") redirect("/login");

  if (result.status !== "ok") {
    return (
      <main>
        <h1>التبرعات المتاحة</h1>
        <p role="alert">تعذّر تحميل التبرعات. حاول مجددًا.</p>
        <Link href="/dashboard">العودة إلى حسابي</Link>
      </main>
    );
  }

  const { data: donations, current_page, last_page } = result.page;

  // Keeps the nearby search in the page links.
  const pageHref = (target: number) => {
    const query = new URLSearchParams({ page: String(target) });
    if (near) {
      query.set("lat", String(near.lat));
      query.set("lng", String(near.lng));
      query.set("radius_km", String(near.radiusKm));
    }
    return `/donations?${query}`;
  };

  if (last_page > 0 && current_page > last_page) {
    redirect(pageHref(last_page));
  }

  return (
    <main>
      <Link href="/dashboard">العودة إلى حسابي</Link>
      <h1>التبرعات المتاحة</h1>

      <NearbySearch saved={savedLocation} current={near} />

      {near && (
        <p role="status">
          التبرعات ضمن {near.radiusKm} كم، الأقرب أولًا. المسافات تقريبية، ويظهر
          العنوان الدقيق بعد الحجز.
        </p>
      )}

      {donations.length === 0 ? (
        <p>
          {near
            ? "لا توجد تبرعات متاحة ضمن هذه المسافة. جرّب مسافة أكبر."
            : "لا توجد تبرعات متاحة حاليًا."}
        </p>
      ) : (
        <ul>
          {donations.map((donation) => (
            <li key={donation.id}>
              <h2>
                <Link href={`/donations/${donation.id}`}>{donation.title}</Link>
              </h2>
              {donation.description && <p>{donation.description}</p>}
              <p>
                الكمية <bdi>{donation.quantity_kg}</bdi> كجم
              </p>
              {donation.distance_km !== undefined && (
                <p>
                  على بعد نحو{" "}
                  <bdi>{distanceFormatter.format(donation.distance_km)}</bdi> كم
                </p>
              )}
              <p>
                ينتهي في{" "}
                <time dateTime={donation.expires_at}>
                  {dateFormatter.format(new Date(donation.expires_at))}
                </time>
              </p>
              {isVolunteer && <ClaimButton donationId={donation.id} />}
            </li>
          ))}
        </ul>
      )}

      {last_page > 1 && (
        <nav aria-label="صفحات التبرعات">
          {current_page > 1 && (
            <Link href={pageHref(current_page - 1)}>السابقة</Link>
          )}
          <span>
            {" "}
            الصفحة {current_page} من {last_page}{" "}
          </span>
          {current_page < last_page && (
            <Link href={pageHref(current_page + 1)}>التالية</Link>
          )}
        </nav>
      )}
    </main>
  );
}
