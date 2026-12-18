import { useEffect, useState, type FormEvent } from "react";

type Admin = { name: string; email: string; role: string };

const sessionUrl = "/api/v1/admin/session";

export default function App() {
  const [admin, setAdmin] = useState<Admin | null>(null);
  const [checking, setChecking] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    const controller = new AbortController();

    async function restoreSession() {
      try {
        const response = await fetch(sessionUrl, {
          headers: { Accept: "application/json" },
          signal: controller.signal,
          cache: "no-store",
        });

        if (response.status === 401 || response.status === 403) return;
        if (!response.ok) throw new Error();

        const result = await response.json();
        if (!controller.signal.aborted) setAdmin(result.data);
      } catch {
        if (!controller.signal.aborted) setError("تعذّر التحقق من الجلسة.");
      } finally {
        if (!controller.signal.aborted) setChecking(false);
      }
    }

    void restoreSession();
    return () => controller.abort();
  }, []);

  async function login(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);

    setBusy(true);
    setError("");

    try {
      const response = await fetch(sessionUrl, {
        method: "POST",
        headers: { Accept: "application/json", "Content-Type": "application/json" },
        body: JSON.stringify({
          email: form.get("email"),
          password: form.get("password"),
        }),
      });

      const result = await response.json();
      if (!response.ok) {
        setError(result.message || "تعذّر تسجيل الدخول.");
        return;
      }

      setAdmin(result.data);
    } catch {
      setError("تعذّر الاتصال بالخادم.");
    } finally {
      setBusy(false);
    }
  }

  async function logout() {
    setBusy(true);
    setError("");

    try {
      const response = await fetch(sessionUrl, {
        method: "DELETE",
        headers: { Accept: "application/json" },
      });
      if (!response.ok) throw new Error();
      setAdmin(null);
    } catch {
      setError("تعذّر تسجيل الخروج. حاول مجددًا.");
    } finally {
      setBusy(false);
    }
  }

  if (checking)
    return (
      <main>
        <p role="status">جارٍ التحقق من الجلسة…</p>
      </main>
    );

  return (
    <main>
      <h1>لوحة الإدارة</h1>
      {error && <p role="alert">{error}</p>}

      {admin ? (
        <>
          <p>مرحبًا، {admin.name}</p>
          <p>
            <bdi>{admin.email}</bdi>
          </p>
          <button type="button" onClick={logout} disabled={busy}>
            تسجيل الخروج
          </button>
        </>
      ) : (
        <form onSubmit={login}>
          <p>
            <label htmlFor="email">البريد الإلكتروني</label>
            <br />
            <input
              id="email"
              name="email"
              type="email"
              autoComplete="username"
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
          <button type="submit" disabled={busy}>
            {busy ? "جارٍ تسجيل الدخول…" : "دخول"}
          </button>
        </form>
      )}
    </main>
  );
}
