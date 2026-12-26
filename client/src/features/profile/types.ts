export type Profile = {
  user: {
    id: number;
    name: string;
    email: string;
    role: string;
    phone: string | null;
    latitude: string | null;
    longitude: string | null;
    impact_score: number;
  };
  stats: {
    delivered_count: number;
    delivered_kg: number;
    in_progress_count: number;
  };
};

export type FormState = {
  status?: "saved" | "error";
  message?: string;
  errors?: Record<string, string[]>;
  values?: Record<string, string>;
};

export const roleLabels: Record<string, string> = {
  donor: "متبرع",
  volunteer: "متطوع",
  recipient: "جهة مستفيدة",
  admin: "مدير",
};
