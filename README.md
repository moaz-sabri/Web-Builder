# Site Template

قالب موقع بلوحة تحكم لمدير واحد: معرض أعمال، متجر بسيط، حجوزات، أو موقع تعريفي.

*single-admin website template (PHP 8.2, Twig, Eloquent, Bootstrap 5.3). Arabic (RTL) and English.*

## المميزات

- محرر صفحات مرئي: 19 عنصرًا وقوالب جاهزة.
- 4 أنواع مواقع، لكل منها نموذج تواصل وصفحة رئيسية جاهزة.
- فورمات يصممها المالك، وكتالوج بتصنيفات وبحث، وصور WebP.
- طلب لكل منتج مع صفحة تتبع برمز QR، بلا سلة وبلا حسابات زبائن.
- تصدير واستيراد الموقع بملف واحد.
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

افتح http://127.0.0.1:8001 واكتب رمز الإعداد من `docker compose exec app-001 php bin/console setup-token`، ثم أنشئ حساب المدير.

## التوثيق

| الملف | المحتوى |
|---|---|
| [docs/INSTALL.md](docs/INSTALL.md) | التثبيت خطوة بخطوة، الإعدادات، النشر، التحديث |
| [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) | بنية الكود وكيف تضيف بلوكًا أو صفحة |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | الطبقات والبيانات |
| [SECURITY.md](SECURITY.md) | الحماية الموجودة وقائمة ما قبل النشر |

## الترخيص

للاستخدام الشخصي غير التجاري فقط (ليس مفتوح المصدر) — راجع [LICENSE](LICENSE).
