import { useEffect, useState } from 'react';

const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8001/api/v1';
const healthUrl = `${apiBaseUrl.replace(/\/+$/, '')}/health`;

const statusLabels = {
  checking: 'جارٍ التحقق من اتصال الخادم…',
  available: 'الخادم متصل',
  unavailable: 'الخادم غير متاح حاليًا',
};

export default function App() {
  const [status, setStatus] = useState<keyof typeof statusLabels>('checking');
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    const controller = new AbortController();
    const signal = AbortSignal.any([controller.signal, AbortSignal.timeout(3000)]);

    async function checkApi() {
      try {
        const response = await fetch(healthUrl, { cache: 'no-store', signal });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const health: { status?: string } | null = await response.json();
        if (!controller.signal.aborted) {
          setStatus(health?.status === 'ok' ? 'available' : 'unavailable');
        }
      } catch {
        if (!controller.signal.aborted) setStatus('unavailable');
      }
    }

    void checkApi();
    return () => controller.abort();
  }, [attempt]);

  return (
    <main>
      <h1>لوحة التحكم</h1>
      <section aria-labelledby="api-heading">
        <h2 id="api-heading">اتصال الخادم</h2>
        <p role="status" data-status={status}>{statusLabels[status]}</p>
        <button
          type="button"
          disabled={status === 'checking'}
          onClick={() => {
            setStatus('checking');
            setAttempt((previous) => previous + 1);
          }}
        >
          إعادة التحقق
        </button>
      </section>
    </main>
  );
}
