import { connection } from 'next/server';

async function isApiAvailable(): Promise<boolean> {
  const baseUrl = process.env.API_BASE_URL || 'http://127.0.0.1:8001/api/v1';

  try {
    const response = await fetch(`${baseUrl.replace(/\/+$/, '')}/health`, {
      cache: 'no-store',
      signal: AbortSignal.timeout(3000),
    });

    if (!response.ok) return false;

    const health: { status?: string } | null = await response.json();
    return health?.status === 'ok';
  } catch {
    return false;
  }
}

export default async function Home() {
  await connection();
  const isAvailable = await isApiAvailable();

  return (
    <main>
      <h1><bdi>ZeroHunger</bdi></h1>
      <p>منصة لتنسيق إيصال فائض الطعام إلى الجهات المستفيدة.</p>
      <p className="status" data-available={isAvailable}>
        {isAvailable ? 'الخادم متصل' : 'الخادم غير متاح حاليًا'}
      </p>
    </main>
  );
}
