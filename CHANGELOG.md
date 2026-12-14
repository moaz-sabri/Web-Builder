# Changelog

## [Unreleased]
- النشر: ملف workflow واحد (فحص ← بناء ← رفع ← تحقق)، ونفس الفحص في Docker محلياً وعلى GitHub وقبل `git push`.
- Foundation Standard 2.2.0: `npm run package` يبني زيب النشر.
### Changed
- Foundation Standard v2: الـ core الخاص صار `app/Core` المشترك (مُدار)، والـ Models صارت **Eloquent**، والمستودعات تستعمل query builder.
- `public/index.php` و`bin/console` موحّدان؛ المسارات في `app/routes.php`، والأوامر في `app/Config/commands.php`.
- الهجرات تُسجَّل في جدول `migrations` (مع تبنٍّ تلقائي للقواعد القديمة عبر `settings._schema`).
- `resources/` → `src/`، `languages/` → `src/i18n/` (مفاتيح مسطّحة)، والأصول تُبنى إلى `public/assets/` ولا تُرفع.
- Docker: `app-001`, `web-001` (8001), `mysql-001`, `phpmyadmin-001` (9001), `redis-001`, `node-001`.
- أيقونات PWA المولّدة: `/icons/icon-{size}.png`. `.env`: `DB_PASS` → `DB_PASSWORD`.
- قوالب Twig بأسماء kebab-case.

### Added
- اختبارات PHP (`composer test`، SQLite في الذاكرة) واختبار ترجمات (`npm test`).
