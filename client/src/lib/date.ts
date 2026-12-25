export const dateFormatter = new Intl.DateTimeFormat("ar-SA", {
  calendar: "gregory",
  dateStyle: "medium",
  timeStyle: "short",
  timeZone: "Asia/Riyadh",
});

/**
 * Formats an ISO time as a value for <input type="datetime-local">
 * in Riyadh time (UTC+3 all year, no daylight saving).
 */
export function toRiyadhInputValue(iso: string) {
  const riyadh = new Date(new Date(iso).getTime() + 3 * 60 * 60 * 1000);
  return riyadh.toISOString().slice(0, 16);
}
