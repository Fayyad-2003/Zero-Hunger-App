"use client";

import { useRef, useState } from "react";
import { FieldError } from "../../features/profile/FormMessage";
import { locate } from "../../features/geo/locate";

type Props = {
  latitude: string;
  longitude: string;
  errors: Record<string, string[]>;
};

/** Latitude and longitude, typed in or filled from the browser. */
export default function LocationFields({ latitude, longitude, errors }: Props) {
  const latRef = useRef<HTMLInputElement>(null);
  const lngRef = useRef<HTMLInputElement>(null);
  const [message, setMessage] = useState<string>();
  const [locating, setLocating] = useState(false);

  async function fill() {
    setMessage(undefined);
    setLocating(true);
    try {
      const { lat, lng } = await locate();
      latRef.current!.value = String(lat);
      lngRef.current!.value = String(lng);
      setMessage("تم تحديد موقعك. اضغط «حفظ» لحفظه.");
    } catch (error) {
      setMessage((error as Error).message);
    } finally {
      setLocating(false);
    }
  }

  function clear() {
    latRef.current!.value = "";
    lngRef.current!.value = "";
    setMessage("سيُحذف موقعك المحفوظ عند الضغط على «حفظ».");
  }

  return (
    <fieldset>
      <legend>موقعي (اختياري، لعرض التبرعات القريبة)</legend>
      <p>
        <label htmlFor="latitude">خط العرض</label>
        <br />
        <input
          id="latitude"
          name="latitude"
          type="number"
          dir="ltr"
          min={-90}
          max={90}
          step={0.000001}
          ref={latRef}
          defaultValue={latitude}
          aria-invalid={Boolean(errors.latitude)}
          aria-describedby={errors.latitude ? "latitude-error" : undefined}
        />
        <FieldError id="latitude" errors={errors.latitude} />
      </p>
      <p>
        <label htmlFor="longitude">خط الطول</label>
        <br />
        <input
          id="longitude"
          name="longitude"
          type="number"
          dir="ltr"
          min={-180}
          max={180}
          step={0.000001}
          ref={lngRef}
          defaultValue={longitude}
          aria-invalid={Boolean(errors.longitude)}
          aria-describedby={errors.longitude ? "longitude-error" : undefined}
        />
        <FieldError id="longitude" errors={errors.longitude} />
      </p>
      <p>
        <button type="button" onClick={fill} disabled={locating}>
          {locating ? "جارٍ تحديد موقعك…" : "استخدم موقعي الحالي"}
        </button>{" "}
        <button type="button" onClick={clear}>
          مسح الموقع
        </button>
      </p>
      {message && <p role="status">{message}</p>}
    </fieldset>
  );
}
