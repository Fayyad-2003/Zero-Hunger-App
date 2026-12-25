import Link from "next/link";
import { redirect } from "next/navigation";
import { getSessionUser } from "../../../features/auth/session";
import { publishDonation } from "./actions";
import DonationForm from "./DonationForm";

export default async function NewDonationPage() {
  const session = await getSessionUser();

  if (session.status === "unauthenticated") redirect("/login");

  if (session.status !== "authenticated") {
    return (
      <main>
        <p role="alert">تعذّر التحقق من الحساب. حاول مجددًا.</p>
      </main>
    );
  }

  if (session.user.role !== "donor") {
    return (
      <main>
        <p>نشر التبرعات متاح لحسابات المتبرعين.</p>
        <Link href="/donations">التبرعات المتاحة</Link>
      </main>
    );
  }

  return (
    <main>
      <Link href="/donations">التبرعات المتاحة</Link>
      <h1>نشر تبرع</h1>
      <DonationForm action={publishDonation} />
    </main>
  );
}
