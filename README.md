# ZeroHunger

ثلاثة مشاريع مستقلة تُشغّل من داخل مجلداتها.

| المجلد | المشروع | العنوان المحلي |
| --- | --- | --- |
| `server` | Laravel 13 API | `http://127.0.0.1:8001/api/v1/health` |
| `client` | Next.js وTypeScript | `http://127.0.0.1:3001` |
| `admin` | React وVite وTypeScript | `http://127.0.0.1:5173` |

يتطلب الخادم PHP 8.3 أو أحدث مع `pdo_sqlite` وComposer. تتطلب الواجهتان Node.js 20.19 أو إصدارًا مدعومًا من 22.12 فما بعد، مع npm.

## إعداد الخادم لأول مرة

نفّذ من `MINE` في PowerShell.

```powershell
Set-Location server
composer install
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
if (-not (Test-Path database/database.sqlite)) {
    New-Item -ItemType File -Path database/database.sqlite | Out-Null
}
php artisan migrate
composer dev
```

## تشغيل الواجهة ولوحة التحكم

من `MINE` افتح طرفية لكل مشروع وشغّل الأوامر التالية داخل `client` ثم داخل `admin`.

```powershell
npm ci
npm run dev
```

تعرض الصفحتان نتيجة الطلب إلى `GET /api/v1/health`. عند تغيير عنوان الـ API، انسخ `.env.example` إلى `.env.local` داخل المشروع المطلوب واضبط `API_BASE_URL` في `client` أو `VITE_API_BASE_URL` في `admin`. في الخادم، يحدد `CORS_ALLOWED_ORIGINS` نطاقات لوحة التحكم التي يُسمح لها بطلب مسار فحص الاتصال عبر المتصفح.

## التحقق

- داخل `server` شغّل `php artisan test`.
- داخل `client` و`admin` شغّل `npm run typecheck` و`npm run build`.
