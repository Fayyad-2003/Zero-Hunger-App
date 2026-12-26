import Form from "next/form";
import { redirect } from "next/navigation";
import { getSessionUser } from "../../features/auth/session";
import { getUnreadCount } from "../../features/notifications/api";
import { logoutAction } from "./actions";
import Link from "next/link";

type Props = {
  searchParams: Promise<{ error?: string | string[] }>;
};

export default async function DashboardPage({ searchParams }: Props) {
  const session = await getSessionUser();
  if (session.status === "unauthenticated") redirect("/login");

  if (session.status !== "authenticated") {
    return (
      <main>
        <p role="alert">تعذّر تحميل بيانات الحساب. حاول مجددًا.</p>
      </main>
    );
  }

  const { user } = session;

  const [{ error }, unread] = await Promise.all([
    searchParams,
    getUnreadCount(),
  ]);

  return (
    <main>
      <h1>حسابي</h1>
      <p>مرحبًا، {user.name}</p>
      <p>
        البريد الإلكتروني <bdi>{user.email}</bdi>
      </p>
      <p>
        الدور <bdi>{user.role}</bdi>
      </p>

      <p>
        <Link href="/profile">ملفي الشخصي ونقاط الأثر</Link>
      </p>

      <p>
        <Link href="/notifications">
          الإشعارات
          {unread ? ` (${unread} جديد)` : ""}
        </Link>
      </p>

      <p>
        <Link href="/donations">التبرعات المتاحة</Link>
      </p>

      {user.role === "donor" && (
        <>
          <p>
            <Link href="/donations/new">نشر تبرع</Link>
          </p>
          <p>
            <Link href="/donations/mine">تبرعاتي ورموز الاستلام</Link>
          </p>
        </>
      )}

      {user.role === "volunteer" && (
        <p>
          <Link href="/claims">حجوزاتي</Link>
        </p>
      )}

      {error === "logout" && (
        <p role="alert">تعذّر تسجيل الخروج. حاول مجددًا.</p>
      )}

      <Form action={logoutAction}>
        <button type="submit">تسجيل الخروج</button>
      </Form>
    </main>
  );
}
