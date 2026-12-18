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

تحتاج لوحة التحكم إلى Laravel وVite. يمرّر Vite الطلبات تحت `/api/v1/admin` إلى Laravel، ويُضبط عنوان الخادم عبر `LARAVEL_PROXY_TARGET` في `admin/.env.local` عند تغيير المنفذ. اضبط `ADMIN_ORIGIN` في `server/.env` على عنوان اللوحة.

عند النشر، قدّم ملفات لوحة React ومرّر `/api/v1/admin` إلى Laravel من النطاق نفسه، واضبط `ADMIN_ORIGIN` على عنوان HTTPS للوحة و`SESSION_SECURE_COOKIE=true` على الخادم. يستخدم الموقع العام `API_BASE_URL` في `client/.env.local` للاتصال بـ Laravel.

## التحقق

- داخل `server` شغّل `php artisan test`.
- داخل `client` و`admin` شغّل `npm run typecheck` و`npm run build`.
