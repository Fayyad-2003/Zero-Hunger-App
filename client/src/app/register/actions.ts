"use server";

import { redirect } from "next/navigation";
import { registerAccount } from "../../features/auth/api";
import { startSession } from "../../features/auth/session";

export type RegisterState = {
  message?: string;
  errors?: Record<string, string[]>;
  values?: { name: string; email: string; role: string };
};

const roles = ["donor", "volunteer", "recipient"];

export async function registerAction(
  _previousState: RegisterState,
  form: FormData,
): Promise<RegisterState> {
  const read = (name: string) => {
    const value = form.get(name);
    return typeof value === "string" ? value : "";
  };

  const input = {
    name: read("name").trim(),
    email: read("email").trim(),
    password: read("password"),
    password_confirmation: read("password_confirmation"),
    role: read("role"),
  };

  // Passwords are never sent back to the browser.
  const values = { name: input.name, email: input.email, role: input.role };

  if (!roles.includes(input.role)) {
    return { errors: { role: ["اختر نوع الحساب."] }, values };
  }

  const result = await registerAccount(input);

  if (result.status === "invalid") {
    return {
      message: "راجع الحقول المحددة وحاول مجددًا.",
      errors: result.errors,
      values,
    };
  }

  if (result.status === "limited") {
    return { message: "محاولات كثيرة. انتظر دقيقة ثم حاول مجددًا.", values };
  }

  if (result.status !== "created") {
    return { message: "تعذّر إنشاء الحساب حاليًا. حاول مجددًا.", values };
  }

  // The account exists now; sign in with the same credentials.
  const session = await startSession(form);
  redirect(session === "signed-in" ? "/dashboard" : "/login?registered=1");
}
