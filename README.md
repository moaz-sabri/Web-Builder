# Site Template

قالب موقع بلوحة تحكم لمدير واحد: معرض أعمال، متجر بسيط، حجوزات، أو موقع تعريفي.

*single-admin website template (PHP 8.2, Twig, Eloquent, Bootstrap 5.3). Arabic (RTL) and English.*

## المميزات

- 4 أنواع مواقع، كل نوع بأقسامه ونموذج التواصل الخاص به.
- 11 نوع قسم (غلاف، من نحن، منتجات، معرض، أسئلة شائعة، تواصل…) تُرتّب وتُعدّل من `/admin`.
- كتالوج بتصنيفات وبحث، والصور يُعاد ترميزها إلى WebP.
- صندوق وارد لطلبات وحجوزات ورسائل الزوار، مع حماية من الإغراق.
- SEO: ‏JSON-LD و sitemap و robots.
- يعمل على استضافة PHP عادية، وRedis اختياري.

## المتطلبات

| الأداة | الإصدار |
|---|---|
| PHP | 8.2 أو أحدث (`pdo_mysql`, `mbstring`, `gd`, `fileinfo`) |
| قاعدة البيانات | MySQL 8 أو MariaDB 10.6+ (أو SQLite للتجربة) |
| Composer | 2 |
| Node.js | 22 (لبناء CSS و JS فقط) |

## تشغيل سريع (Docker)

```bash
cp .env.example .env
docker compose up -d
```

افتح http://127.0.0.1:8001 ثم اختر نوع الموقع وأنشئ حساب المدير.

## التوثيق

| الملف | المحتوى |
|---|---|
| [docs/INSTALL.md](docs/INSTALL.md) | التثبيت خطوة بخطوة، الإعدادات، النشر، التحديث |
| [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) | بنية الكود وكيف تضيف قسماً أو صفحة |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | الطبقات والبيانات |
| [SECURITY.md](SECURITY.md) | الحماية الموجودة وقائمة ما قبل النشر |

## الترخيص

للاستخدام الشخصي غير التجاري فقط (ليس مفتوح المصدر) — راجع [LICENSE](LICENSE).
