import Form from "next/form";
import { loginAction } from "./actions";
import Link from "next/link";

type Props = {
  searchParams: Promise<{
    error?: string | string[];
    registered?: string | string[];
  }>;
};

function loginErrorMessage(error: string | string[] | undefined) {
  switch (error) {
    case "invalid":
      return "تحقق من البريد الإلكتروني وكلمة المرور.";
    case "limited":
      return "محاولات كثيرة. انتظر قليلًا ثم حاول مجددًا.";
    case "unavailable":
      return "تعذّر تسجيل الدخول حاليًا. حاول مجددًا.";
  }
}

export default async function LoginPage({ searchParams }: Props) {
  const { error, registered } = await searchParams;
  const message = loginErrorMessage(error);

  return (
    <main>
      <h1>تسجيل الدخول</h1>
      {registered === "1" && (
        <p role="status">تم إنشاء حسابك. سجّل الدخول للمتابعة.</p>
      )}
      {message && <p role="alert">{message}</p>}
      <Form action={loginAction}>
        <p>
          <label htmlFor="email">البريد الإلكتروني</label>
          <br />
          <input
            id="email"
            name="email"
            type="email"
            autoComplete="username"
            dir="ltr"
            required
          />
        </p>
        <p>
          <label htmlFor="password">كلمة المرور</label>
          <br />
          <input
            id="password"
            name="password"
            type="password"
            autoComplete="current-password"
            required
          />
        </p>

        <button type="submit">دخول</button>
      </Form>
      <p>
        ليس لديك حساب؟ <Link href="/register">أنشئ حسابًا</Link>
      </p>
    </main>
  );
}
