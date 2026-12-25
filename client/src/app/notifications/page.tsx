import Form from "next/form";
import Link from "next/link";
import { redirect } from "next/navigation";
import { getSessionUser } from "../../features/auth/session";
import { getNotifications } from "../../features/notifications/api";
import {
  notificationLink,
  notificationMessage,
} from "../../features/notifications/types";
import { dateFormatter } from "../../lib";
import { markAllReadAction, openNotificationAction } from "./actions";

export default async function NotificationsPage(
  props: PageProps<"/notifications">,
) {
  const { page: rawPage } = await props.searchParams;
  const parsedPage = typeof rawPage === "string" ? Number(rawPage) : 1;
  const page =
    Number.isSafeInteger(parsedPage) && parsedPage > 0 ? parsedPage : 1;

  const [result, session] = await Promise.all([
    getNotifications(page),
    getSessionUser(),
  ]);

  if (result.status === "unauthenticated") redirect("/login");

  if (result.status !== "ok" || session.status !== "authenticated") {
    return (
      <main>
        <h1>الإشعارات</h1>
        <p role="alert">تعذّر تحميل الإشعارات. حاول مجددًا.</p>
        <Link href="/dashboard">العودة إلى حسابي</Link>
      </main>
    );
  }

  const { data: notifications, current_page, last_page } = result.page;
  if (last_page > 0 && current_page > last_page) {
    redirect(`/notifications?page=${last_page}`);
  }

  const role = session.user.role;
  const hasUnread = notifications.some((n) => n.read_at === null);

  return (
    <main>
      <Link href="/dashboard">العودة إلى حسابي</Link>
      <h1>الإشعارات</h1>

      {hasUnread && (
        <Form action={markAllReadAction}>
          <button type="submit">تعليم الكل كمقروء</button>
        </Form>
      )}

      {notifications.length === 0 ? (
        <p>لا توجد إشعارات بعد.</p>
      ) : (
        <ul>
          {notifications.map((notification) => {
            const unread = notification.read_at === null;
            const message = notificationMessage(notification, role);

            return (
              <li key={notification.id}>
                <p>
                  {unread ? (
                    <strong>
                      <span className="visually-hidden">جديد: </span>
                      {message}
                    </strong>
                  ) : (
                    message
                  )}
                </p>
                <p>
                  <time dateTime={notification.created_at}>
                    {dateFormatter.format(new Date(notification.created_at))}
                  </time>
                </p>
                <Form
                  action={openNotificationAction.bind(
                    null,
                    notification.id,
                    notificationLink(notification, role),
                  )}
                >
                  <button type="submit">عرض</button>
                </Form>
              </li>
            );
          })}
        </ul>
      )}

      {last_page > 1 && (
        <nav aria-label="صفحات الإشعارات">
          {current_page > 1 && (
            <Link href={`/notifications?page=${current_page - 1}`}>
              السابقة
            </Link>
          )}
          <span>
            {" "}
            الصفحة {current_page} من {last_page}{" "}
          </span>
          {current_page < last_page && (
            <Link href={`/notifications?page=${current_page + 1}`}>
              التالية
            </Link>
          )}
        </nav>
      )}
    </main>
  );
}
