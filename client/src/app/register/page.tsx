import Link from "next/link";
import { redirect } from "next/navigation";
import { getSessionUser } from "../../features/auth/session";
import RegisterForm from "./RegisterForm";

export default async function RegisterPage() {
  const session = await getSessionUser();
  if (session.status === "authenticated") redirect("/dashboard");

  return (
    <main>
      <h1>إنشاء حساب</h1>
      <RegisterForm />
      <p>
        لديك حساب؟ <Link href="/login">سجّل الدخول</Link>
      </p>
    </main>
  );
}
