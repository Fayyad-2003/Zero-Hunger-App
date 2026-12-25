export type ClaimEvent =
  | "claimed"
  | "picked_up"
  | "delivered"
  | "cancelled"
  | "released";

export type AppNotification = {
  id: string;
  type: string;
  data: {
    event: ClaimEvent;
    claim_id: number;
    donation_id: number;
    donation_title: string;
    volunteer_name: string;
  };
  read_at: string | null;
  created_at: string;
};

/**
 * Messages are built here from the stored facts. Arabic verbs agree with
 * the doer's gender, which we do not know, so sentences are passive.
 */
export function notificationMessage(
  notification: AppNotification,
  viewerRole: string,
) {
  const { event, donation_title: title, volunteer_name: volunteer } =
    notification.data;

  switch (event) {
    case "claimed":
      return `تم حجز تبرعك «${title}» من قِبل ${volunteer}.`;
    case "picked_up":
      return `تم استلام تبرعك «${title}» من قِبل ${volunteer}.`;
    case "delivered":
      return `تم تسليم تبرعك «${title}» بنجاح. شكرًا لعطائك!`;
    case "cancelled":
      return `أُلغي حجز تبرعك «${title}»، وعاد إلى القائمة إن لم تنتهِ صلاحيته.`;
    case "released":
      return viewerRole === "volunteer"
        ? `أُلغي حجزك لـ«${title}» تلقائيًا لانتهاء مهلة الاستلام.`
        : `انتهت مهلة استلام تبرعك «${title}»، فأُلغي الحجز تلقائيًا.`;
  }
}

export function notificationLink(
  notification: AppNotification,
  viewerRole: string,
) {
  return viewerRole === "volunteer"
    ? "/claims"
    : `/donations/${notification.data.donation_id}`;
}
