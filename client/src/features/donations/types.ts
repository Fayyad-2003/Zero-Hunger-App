export type DonationStatus =
  | "available"
  | "reserved"
  | "picked_up"
  | "delivered"
  | "expired"
  | "cancelled";

export type ClaimStatus = "active" | "picked_up" | "delivered" | "cancelled";

export type Claim = {
  id: number;
  donation_id: number;
  status: ClaimStatus;
  notes: string | null;
  picked_up_at: string | null;
  delivered_at: string | null;
  cancel_reason: "volunteer" | "timeout" | null;
  /** Set only while the claim is active: after this time it is released. */
  pickup_deadline: string | null;
  created_at: string;
  volunteer?: { id: number; name: string };
  donation?: Donation;
};

export type Donation = {
  id: number;
  donor_id?: number;
  donor?: { id: number; name: string };
  title: string;
  description: string | null;
  quantity_kg: string;
  pickup_address?: string;
  latitude?: string;
  longitude?: string;
  expires_at: string;
  status?: DonationStatus;
  active_claim?: Claim | null;
};

export type DonationFormState = {
  message?: string;
  errors?: Record<string, string[]>;
  values?: Record<string, string>;
};

export const donationStatusLabels: Record<DonationStatus, string> = {
  available: "متاح",
  reserved: "محجوز، بانتظار الاستلام",
  picked_up: "تم الاستلام، في الطريق",
  delivered: "تم التسليم",
  expired: "انتهت صلاحيته",
  cancelled: "ملغى",
};

export const claimStatusLabels: Record<ClaimStatus, string> = {
  active: "بانتظار الاستلام",
  picked_up: "تم الاستلام، بانتظار التسليم",
  delivered: "تم التسليم",
  cancelled: "ملغى",
};
