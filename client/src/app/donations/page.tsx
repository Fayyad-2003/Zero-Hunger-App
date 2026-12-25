import Link from "next/link";
import { redirect } from "next/navigation";
import { getSessionUser } from "../../features/auth/session";
import ClaimButton from "../../features/donations/ClaimButton";
import { dateFormatter } from "../../lib";
import { getDonations } from "./data";

type Props = {
  searchParams: Promise<{ page?: string | string[] }>;
};

export default async function DonationsPage({ searchParams }: Props) {
  const { page: rawPage } = await searchParams;
  const parsedPage = typeof rawPage === "string" ? Number(rawPage) : 1;
  const page =
    Number.isSafeInteger(parsedPage) && parsedPage > 0 ? parsedPage : 1;

  const [result, session] = await Promise.all([
    getDonations(page),
    getSessionUser(),
  ]);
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

  if (current_page > last_page) {
    redirect(`/donations?page=${last_page}`);
  }

  return (
    <main>
      <Link href="/dashboard">العودة إلى حسابي</Link>
      <h1>التبرعات المتاحة</h1>

      {donations.length === 0 ? (
        <p>لا توجد تبرعات متاحة حاليًا.</p>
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
            <Link href={`/donations?page=${current_page - 1}`}>السابقة</Link>
          )}
          <span>
            {" "}
            الصفحة {current_page} من {last_page}{" "}
          </span>
          {current_page < last_page && (
            <Link href={`/donations?page=${current_page + 1}`}>التالية</Link>
          )}
        </nav>
      )}
    </main>
  );
}
