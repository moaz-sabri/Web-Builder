<!-- Managed by Foundation — identical in every full-stack project. -->
# النشر — Site Template

## Docker (التطوير)
```bash
cp .env.example .env
docker compose up -d                   # http://127.0.0.1:8001
docker compose --profile tools up -d   # + phpMyAdmin http://127.0.0.1:9001
docker compose logs -f app-001
docker compose exec app-001 composer test
docker compose down        # docker compose down -v يحذف القاعدة
```
الخدمات: `app-001` (PHP-FPM، يشغّل `composer install` ويبني قاعدة فارغة من `database/schema.sql` عند البدء)، `web-001` (nginx)، `mysql-001`، `node-001` (يبني الأصول مرة ثم يتوقف؛ للمراقبة: `docker compose run --rm node-001 node scripts/serve.mjs --no-server`)، و`phpmyadmin-001` عند الطلب فقط (`--profile tools`).

## استضافة PHP (الإنتاج)
```bash
composer install --no-dev -o     # أو داخل حاوية app-001
npm ci && npm run package        # ← release/site-template-<الوقت>.zip
```
ارفع الزيب وفكّه، ثم اتبع `DEPLOY.txt` الموجود داخله (فيه أيضاً `deploy/nginx.conf`).

## النشر من GitHub إلى VPS
الدمج في الفرع الرئيسي يشغّل ملفاً واحداً `deploy.yml`: فحص ← بناء ← رفع ← تحقق. يدوياً: **Actions ← Deploy ← Run workflow**.

- الفحص `scripts/check.sh` داخل `docker/check.yml`، نفسه على جهازك (`docker compose -f docker/check.yml run --rm --build check`) وعلى GitHub.
- يوقف النشر: أخطاء الكود والاختبارات والبناء، الثغرات العالية والحرجة، قاعدة ناقصة الجداول، وموقع لا يعرض الإصدار الجديد أو يرد 5xx. الباقي تنبيه.
- فحص تلقائي قبل الرفع (مرة لكل نسخة من المستودع): `git config core.hooksPath .githooks`.
- على الخادم لا يُلمس `.env` ولا الملفات المرفوعة ولا القاعدة. القاعدة الفارغة وحدها يبنيها أول نشر. وإذا لم يوجد `.env` يُنشأ واحد افتراضي (SQLite ومفتاح جديد) مع تنبيه لتغيير قيمه، بشرط أن جذر الويب `public/`. موقع جديد: هيّئه مرة بـ `tools/server/new-site.sh` من Foundation.
- إيقاف النشر: متغيّر المستودع `AUTO_DEPLOY` بقيمة `false`، أو `[skip deploy]` في رسالة الـ commit.
- الرجوع: `git revert <commit>` ثم `git push`، أو افتح تشغيلاً أقدم في Actions ثم **Re-run all jobs**. القاعدة لا تتغير.

**حالة الموقع وأي نسخة تعمل الآن؟** `/api/health` صفحة عامة لا تحتاج دخولاً، افتحها في المتصفح أو:
```bash
curl -s "https://example.com/api/health?t=$(date +%s)"
```
`status` و`database` = `ok` أو `fail` (والرد 503 عند تعطل القاعدة). إن ظهرت 404 من nginx فجذر الويب ليس مجلد `public`، أو الطلبات لا تصل إلى `index.php`. `release` = أول 7 أحرف من الـ commit ثم رقم التشغيل ثم رقم المحاولة، و`number` = رقم التشغيل كما يظهر في Actions، و`deployed_at` بتوقيت UTC. قارنها بآخر سطر في تشغيل GitHub. القيمة `unknown` تعني أن النسخة لم تُنشر من GitHub.

**Secrets** (Settings ← Secrets and variables ← Actions):

| الاسم | القيمة |
|---|---|
| `VPS_HOST` | عنوان الخادم فقط، مثل `203.0.113.10` |
| `VPS_PORT` | منفذ SSH (الافتراضي 22) |
| `VPS_USER` | مستخدم الموقع (مالك ملفاته)، وليس `root` |
| `VPS_SSH_KEY` | المفتاح الخاص كاملاً، بلا كلمة سر، ومخصّص للنشر فقط |
| `VPS_KNOWN_HOSTS` | ناتج `ssh-keyscan -p PORT HOST`؛ قارن البصمة بناتج `ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub` على الخادم |
| `DEPLOY_PATH` | المسار الكامل لمجلد الموقع الذي فيه `.env`، مثل `/home/user/htdocs/example.com` |

**كل موقع له مستخدم؟** (CloudPanel مثلاً) عندها `VPS_USER` يختلف من موقع لآخر، والنصف العام للمفتاح يجب أن يكون في `~/.ssh/authorized_keys` لكل واحد منهم. وإلا يظهر `Permission denied`.
على الخادم بصلاحية root، مع وضع المجال الصحيح والسطر العام (`ssh-keygen -y -f المفتاح-الخاص` يطبعه):
```bash
U=$(stat -c %U /home/*/htdocs/example.com); H=$(getent passwd "$U" | cut -d: -f6)
install -d -m 700 -o "$U" -g "$(id -gn "$U")" "$H/.ssh"
printf '\n%s\n' 'ssh-ed25519 AAAA…' >> "$H/.ssh/authorized_keys"
chown "$U:" "$H/.ssh/authorized_keys"; chmod 600 "$H/.ssh/authorized_keys"
ssh-keygen -lf "$H/.ssh/authorized_keys"   # يجب أن تظهر بصمة المفتاح هنا
```
ما زال مرفوضاً؟ السبب يظهر في `journalctl -u ssh -n 30` (أو `/var/log/auth.log`). الأسباب المعتادة: مجلد المستخدم قابل للكتابة لغيره (`ls -ld "$H"`)، أو مستخدم بلا shell (`getent passwd "$U"`)، أو قيد في `sshd -T | grep -Ei 'allowusers|allowgroups|pubkeyauthentication'`.

**مشاريع الدخول عبر MS فقط** تحتاج سراً سابعاً: `MS_CONNECT_KEY`، لأن مكتبة MS-Connect في مستودع خاص. هو مفتاح قراءة فقط لذلك المستودع وحده:
```bash
ssh-keygen -t ed25519 -N "" -C "deploy ms-connect" -f ms-connect-key
```
- `ms-connect-key.pub` ← مستودع MS-Connect ← Settings ← Deploy keys (بلا Allow write access).
- `ms-connect-key` كاملاً ← السر `MS_CONNECT_KEY` في مستودع المشروع، ثم احذف الملفين. المفتاح نفسه يصلح لكل المشاريع.
- المكتبة تُرسل إلى الخادم مباشرة ولا تدخل نواتج البناء، فنواتج المستودع العام متاحة للجميع.

وفي `.env` على الخادم: `MS_URL` (عنوان MS العام)، `MS_INTERNAL_URL` فارغ، `MS_CLIENT_ID` و`MS_CLIENT_SECRET` من أمر `sso:app` على خادم MS، و`MS_REDIRECT_URI` = `APP_URL` ثم `/auth/callback`.

**على الخادم** (مرة واحدة): ملف `.env` داخل `DEPLOY_PATH` بقيم الإنتاج، وقاعدة بيانات ومستخدم لها، وجذر الويب `DEPLOY_PATH/public`، وHTTPS يعمل.

**nginx:** كل طلب ليس ملفاً موجوداً يجب أن يصل إلى `index.php`، حتى الصور: بعض الأيقونات (`/icons/icon-192.png`) يولّدها PHP. لوحات مثل CloudPanel تعزل الملفات الثابتة في `location` خاص بلا هذا السطر، فتعطي 404. أضفه داخله:
```nginx
location ~* ^.+\.(css|js|jpg|jpeg|gif|png|webp|svg|ico|woff2)$ {
    # … الأسطر الموجودة تبقى
    try_files $uri /index.php$is_args$args;
}
```
الصور المرفوعة ليست في الحزمة: عند نقل موقع قائم انسخ `public/uploads` بيدك مع القاعدة.

- النشر يبدّل الكود فقط. `.env` و`storage/` و`public/uploads` وأي ملف ليس في الحزمة تبقى مكانها.
- الكود القديم (آخر 5) في `~/.deploy/<مجلد الموقع>/`، خارج الويب.
- **القاعدة الموجودة لا تُغيَّر أبداً**، والفارغة تُبنى من `database/schema.sql`. جدول أو عمود جديد: أضفه بيدك، ولا تستعمل `db:install --fresh` هناك لأنه يحذف البيانات.

**HTTPS** إلزامي للكوكيز الآمنة والتثبيت والعمل دون إنترنت.
