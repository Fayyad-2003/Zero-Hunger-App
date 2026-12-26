import Link from "next/link";
import { redirect } from "next/navigation";
import { getProfile } from "../../features/profile/api";
import { roleLabels } from "../../features/profile/types";
import PasswordForm from "./PasswordForm";
import ProfileForm from "./ProfileForm";

const numberFormatter = new Intl.NumberFormat("ar-SA", {
  maximumFractionDigits: 2,
});

const statLabels: Record<string, [string, string, string]> = {
  donor: ["تبرعات وصلت لمستحقيها", "كغ من الطعام أُنقذ", "تبرعات قيد التنفيذ"],
  volunteer: ["توصيلات مكتملة", "كغ من الطعام وُصّل", "حجوزات قيد التنفيذ"],
};

export default async function ProfilePage() {
  const result = await getProfile();
  if (result.status === "unauthenticated") redirect("/login");

  if (result.status !== "ok") {
    return (
      <main>
        <h1>ملفي الشخصي</h1>
        <p role="alert">تعذّر تحميل الملف الشخصي. حاول مجددًا.</p>
        <Link href="/dashboard">العودة إلى حسابي</Link>
      </main>
    );
  }

  const { user, stats } = result.profile;
  const labels = statLabels[user.role];

  return (
    <main>
      <Link href="/dashboard">العودة إلى حسابي</Link>
      <h1>ملفي الشخصي</h1>

      <section aria-labelledby="impact-heading">
        <h2 id="impact-heading">أثرك</h2>
        <p>
          نقاط الأثر:{" "}
          <strong>{numberFormatter.format(user.impact_score)}</strong>
        </p>
        {labels ? (
          <ul>
            <li>
              {labels[0]}: {numberFormatter.format(stats.delivered_count)}
            </li>
            <li>
              {labels[1]}: {numberFormatter.format(stats.delivered_kg)}
            </li>
            <li>
              {labels[2]}: {numberFormatter.format(stats.in_progress_count)}
            </li>
          </ul>
        ) : null}
        <p>تُمنح النقاط عند وصول الطعام إلى مستحقيه فقط، لا عند الحجز.</p>
      </section>

      <section aria-labelledby="details-heading">
        <h2 id="details-heading">بياناتي</h2>
        <p>
          البريد الإلكتروني <bdi>{user.email}</bdi>
        </p>
        <p>نوع الحساب: {roleLabels[user.role] ?? user.role}</p>
        <ProfileForm
          name={user.name}
          phone={user.phone}
          latitude={user.latitude}
          longitude={user.longitude}
        />
      </section>

      <section aria-labelledby="password-heading">
        <h2 id="password-heading">تغيير كلمة المرور</h2>
        <PasswordForm />
      </section>
    </main>
  );
}
