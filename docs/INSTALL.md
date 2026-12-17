# التثبيت

## 1. تشغيل محلي بدون Docker (SQLite)

```bash
composer install
npm ci && npm run build
printf 'APP_DEBUG=true\nDB_DRIVER=sqlite\nDB_PATH=storage/db/dev.sqlite\n' > .env
php -S 127.0.0.1:8001 -t public public/index.php
```

## 2. الإعداد الأول

افتح `/admin/setup` واكتب الرمز الذي يطبعه `php bin/console setup-token`، أو من الطرفية:

```bash
php bin/console install --type=shop --name="متجري" --user=admin --pass='كلمة-مرور-قوية'
```

الأنواع المتاحة: `php bin/console types`.

## 3. ملف `.env`

| المفتاح | الشرح |
|---|---|
| `APP_ENV` / `APP_DEBUG` | على الخادم: `production` و `false` |
| `APP_KEY` | سلسلة عشوائية طويلة: `php -r "echo bin2hex(random_bytes(32));"` |
| `APP_URL` | عنوان موقعك الكامل بدون `/` في آخره |
| `APP_TIMEZONE` | المنطقة الزمنية، مثل `Europe/Paris` |
| `DB_*` | بيانات قاعدة البيانات (غيّر كلمات المرور الافتراضية) |
| `REDIS_HOST` | اتركه فارغاً إذا ما عندك Redis |

## 4. النشر على استضافة PHP

```bash
composer install --no-dev -o
npm ci
npm run package      # ينتج release/*.zip
```

1. ارفع الـ zip وفكّه على الخادم.
2. اجعل جذر الدومين مجلد `public/` (مهم: لا تجعله مجلد المشروع).
3. انسخ `.env.example` إلى `.env` وعدّله.
4. اجعل `storage/` و `public/uploads/` قابلين للكتابة.
5. فعّل HTTPS، ثم افتح `/admin/setup` **فوراً**.

ملف `DEPLOY.txt` داخل الـ zip فيه التفاصيل، و `deploy/nginx.conf` جاهز لـ nginx.

## 5. التحديث

خذ نسخة احتياطية من القاعدة و `.env` و `public/uploads/`، ثم فك الـ zip الجديد فوق القديم وشغّل `php bin/console db:upgrade`
(يضيف الناقص إلى القاعدة ولا يحذف شيئًا).

## 6. الاختبارات

```bash
npm test                  # JavaScript
php tests/php/run.php     # PHP
```
