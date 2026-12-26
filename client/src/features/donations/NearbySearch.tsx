"use client";

import Form from "next/form";
import Link from "next/link";
import { useRef, useState } from "react";
import { locate, radiusOptions } from "../geo/locate";

type Props = {
  /** The user's saved location, if they set one in their profile. */
  saved: { lat: string; lng: string } | null;
  current: { radiusKm: number } | null;
};

export default function NearbySearch({ saved, current }: Props) {
  const formRef = useRef<HTMLFormElement>(null);
  const latRef = useRef<HTMLInputElement>(null);
  const lngRef = useRef<HTMLInputElement>(null);
  const [message, setMessage] = useState<string>();
  const [locating, setLocating] = useState(false);

  function search(lat: string, lng: string) {
    latRef.current!.value = lat;
    lngRef.current!.value = lng;
    formRef.current!.requestSubmit();
  }

  async function searchHere() {
    setMessage(undefined);
    setLocating(true);
    try {
      const { lat, lng } = await locate();
      search(String(lat), String(lng));
    } catch (error) {
      setMessage((error as Error).message);
    } finally {
      setLocating(false);
    }
  }

  return (
    <Form action="/donations" ref={formRef}>
      <fieldset>
        <legend>التبرعات القريبة</legend>
        <input type="hidden" name="lat" ref={latRef} />
        <input type="hidden" name="lng" ref={lngRef} />
        <label htmlFor="radius_km">ضمن مسافة</label>{" "}
        <select
          id="radius_km"
          name="radius_km"
          defaultValue={current?.radiusKm ?? 10}
        >
          {radiusOptions.map((km) => (
            <option key={km} value={km}>
              {km} كم
            </option>
          ))}
        </select>{" "}
        <button type="button" onClick={searchHere} disabled={locating}>
          {locating ? "جارٍ تحديد موقعك…" : "قرب موقعي الحالي"}
        </button>{" "}
        {saved && (
          <button type="button" onClick={() => search(saved.lat, saved.lng)}>
            قرب موقعي المحفوظ
          </button>
        )}
        {current && (
          <>
            {" "}
            <Link href="/donations">عرض كل التبرعات</Link>
          </>
        )}
        {message && <p role="alert">{message}</p>}
        {!saved && (
          <p>
            يمكنك حفظ موقعك في <Link href="/profile">ملفك الشخصي</Link>{" "}
            لاستخدامه لاحقًا.
          </p>
        )}
      </fieldset>
    </Form>
  );
}
