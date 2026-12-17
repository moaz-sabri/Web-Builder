# التطوير — Site Template

## الأوامر
```bash
npm install
npm run dev        # بناء + مراقبة
npm test           # eslint + node --test
npm run build      # → public/assets/
```
Docker: `docker compose up -d` → http://127.0.0.1:8001 · `docker compose exec app-001 composer test`

## أين أضيف

| الشيء | المكان |
|---|---|
| نوع موقع | `app/Config/site-types.php` |
| بلوك | `app/Config/blocks.php` + `templates/blocks/<type>.twig` + أيقونته في `partials/icons.twig` |
| قالب عنصر جاهز | `app/Config/block-templates.php` |
| إعداد | `app/Config/settings.php` + التحقق في `SettingsService::save()` |
| عمود في قاعدة البيانات | `database/schema.sql` ثم `php bin/console db:upgrade` |
| صفحة | مسار في `app/routes.php` + Controller + `templates/pages/` |
| أمر طرفية | `app/Config/commands.php` |
| نص واجهة | `src/i18n/*.json` (كل اللغات) ثم `t("key")` |
| أنماط | `src/sass/app.scss` بعد `@import "foundation/index"` — بالمتغيرات فقط |
| مكوّن واجهة عام | `src/js/foundation/ui/` |

## تفاصيل

### أوامر الطرفية
`db:install [--fresh]` · `db:upgrade` · `db:status` · `install` · `setup-token` · `reset-password` · `export` · `import` · `types` · `seed-demo`

### قاعدة البيانات
ملف واحد `database/schema.sql` بمتغيرات `{ID}` و`{INT}` و`{TEXT}` ليعمل على MySQL وSQLite. `db:upgrade` يضيف الجداول والأعمدة والفهارس الناقصة؛ إعادة التسمية بسطر `-- rename: table.old > new`، ولا يحذف شيئًا.

### بلوك جديد
1. مدخل في `app/Config/blocks.php`: ‏`label`، ‏`icon`، ‏`help`، ‏`fields`.
2. `templates/blocks/<type>.twig`، وقالب أو أكثر في `block-templates.php`.
3. الحقول غير المعرّفة لا تُخزَّن ولا تُعرض (`BlockService`). أضف اختبارًا في `tests/php/BlocksTest.php`.

### قواعد
- Controller يقرأ الطلب ← Service يتحقق ← Repository يستعلم. لا SQL في الخدمات.
- كل POST للمدير داخل مجموعة `AdminOnly` (جلسة + CSRF + إبطال الكاش). POST الزوار يفحص CSRF بنفسه.
- CSP يمنع السكربت المضمّن: الجافاسكربت في `src/js` فقط. بعد تعديل Sass أو JS أعد البناء.
- كل مفتاح `t()` مكتوب حرفيًا (لا مفاتيح مركّبة) وموجود في `src/i18n/ar.json` و`en.json`.

### الاختبار
```bash
composer test                              # SQLite
tests/e2e.sh http://127.0.0.1:8001         # على قاعدة فارغة
```
