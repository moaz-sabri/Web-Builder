<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\InquiryRepository;
use App\Core\Cache;
use App\Repositories\CategoryRepository;
use App\Repositories\ItemRepository;
use App\Repositories\PageRepository;

/**
 * Fictional end-to-end demo ("واحة الخشب للأثاث"): company profile, categories, products with
 * images/brand/SKU/specs/availability, and pages. Used to test SEO + rich results.
 * Replaces existing items, categories and pages. `php bin/console seed-demo`.
 */
final class DemoSeeder
{
    private const BRAND = 'واحة الخشب';

    public function run(string $user = 'admin', string $pass = 'demo12345'): void
    {
        (new InstallService())->ensureSchema();
        $auth = new AuthService();
        if (!$auth->isSetUp()) {
            $auth->createAdmin($user, $pass);
        }
        $this->settings();
        (new InquiryRepository())->clear();
        (new ItemRepository())->clear();
        (new CategoryRepository())->clear();
        (new PageRepository())->clear();
        $imgs = $this->copyImages();
        $cats = $this->categories();
        $this->items($cats, $imgs);
        $this->pages($imgs);
        $this->inquiries();
        Cache::flush();
    }

    private function settings(): void
    {
        (new SettingsService())->save([
            'site_type' => 'shop',
            'name' => 'واحة الخشب',
            'legal_name' => 'شركة واحة الخشب للأثاث المحدودة (مثال وهمي)',
            'tagline' => 'أثاث خشبي مصنوع يدويًا ليدوم لأجيال',
            'meta_description' => 'متجر واحة الخشب: كنب وطاولات طعام ومكاتب وإضاءة بتصاميم عصرية وخامات طبيعية، مع توصيل وتركيب داخل المملكة وضمان حتى سنتين.',
            'currency' => 'ر.س', 'currency_code' => 'SAR', 'country' => 'SA', 'city' => 'الرياض',
            'address' => 'طريق الملك فهد، حي الملقا',
            'phone' => '+966 11 000 0000', 'whatsapp' => '966500000000', 'email' => 'hello@example.com',
            'instagram' => 'https://example.com/social/instagram', 'facebook' => 'https://example.com/social/facebook',
            'x' => 'https://example.com/social/x',
            'primary' => '#8c5e3c', 'accent' => '#c8873f', 'theme' => 'light', 'radius' => 'md',
            'footer' => 'مثال تجريبي — شركة وبيانات وهمية',
        ]);
    }

    /** @return array<string,string> key => "uploads/..." */
    private function copyImages(): array
    {
        $dir = base_path('public/uploads');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $out = [];
        foreach (glob(base_path('database/seeds/demo/*.webp')) ?: [] as $f) {
            $key = basename($f, '.webp');
            copy($f, "$dir/demo-$key.webp");
            $out[$key] = "uploads/demo-$key.webp";
        }
        return $out;
    }

    /** @return array<string,int> */
    private function categories(): array
    {
        $repo = new CategoryRepository();
        $ids = [];
        foreach (['living' => 'غرف المعيشة', 'dining' => 'غرف الطعام', 'office' => 'المكاتب', 'decor' => 'الإضاءة والتخزين'] as $k => $name) {
            $ids[$k] = $repo->create($name);
        }
        return $ids;
    }

    private function items(array $cat, array $img): void
    {
        $repo = new ItemRepository();
        $rows = [
            ['سحاب', 'living', 'sofa', 3490, 'WK-SOF-301', 'in_stock', 1, self::BRAND,
                'كنب ثلاثي المقاعد بتصميم منخفض وهيكل من خشب الزان المجفف، ووسائد إسفنج عالي الكثافة تحافظ على شكلها سنوات. القماش مقاوم للبقع وسهل التنظيف.',
                "الأبعاد | 210 × 92 × 85 سم\nالخامة | هيكل خشب زان وقماش مقاوم للبقع\nاللون | رمادي فاتح\nعدد المقاعد | 3\nالوزن | 48 كجم\nالضمان | سنتان"],
            ['نخيل طاولة طعام', 'dining', 'dining', 4250, 'WK-DIN-114', 'in_stock', 1, self::BRAND,
                'طاولة طعام من الخشب الصلب لست أشخاص مع ست كراسي منجّدة، بحواف مستديرة آمنة للعائلة وطبقة حماية ضد الحرارة والماء.',
                "الأبعاد | 180 × 90 × 76 سم\nالخامة | خشب سنديان طبيعي\nاللون | بني عسلي\nالسعة | 6 أشخاص\nالكراسي | 6 كراسي مرفقة\nالضمان | سنتان"],
            ['أفق كرسي مكتب مريح', 'office', 'chair', 1290, 'AF-CHR-052', 'in_stock', 1, 'ستوديو أفق',
                'كرسي مكتب بدعم قطني قابل للتعديل ومساند ذراعين مرنة وقماش شبكي يسمح بالتهوية خلال ساعات العمل الطويلة.',
                "الارتفاع | قابل للتعديل 98–108 سم\nالخامة | شبك تنفّسي وهيكل نايلون\nاللون | رمادي داكن\nالحمولة القصوى | 120 كجم\nالعجلات | صامتة للأرضيات الخشبية\nالضمان | 3 سنوات"],
            ['رواق مكتب عمل', 'office', 'desk', 2190, 'AF-DSK-210', 'in_stock', 0, 'ستوديو أفق',
                'مكتب بسطح واسع وأدراج جانبية مع فتحة لتمرير الكابلات، مناسب للعمل من المنزل أو المكتب الصغير.',
                "الأبعاد | 160 × 70 × 75 سم\nالخامة | خشب MDF مغطى بقشرة طبيعية\nاللون | عسلي فاتح\nالأدراج | 2\nتمرير الكابلات | نعم\nالضمان | سنتان"],
            ['واحة طاولة قهوة', 'living', 'coffee', 690, 'WK-CTB-077', 'in_stock', 1, self::BRAND,
                'طاولة قهوة منخفضة بأرجل مائلة ورف سفلي للتخزين، تضيف دفئًا لغرفة الجلوس دون أن تأخذ مساحة كبيرة.',
                "الأبعاد | 100 × 55 × 40 سم\nالخامة | خشب زان\nاللون | بني فاتح\nرف تخزين | نعم\nالوزن | 12 كجم\nالضمان | سنة"],
            ['هلال مصباح أرضي', 'decor', 'lamp', 420, 'WK-LMP-018', 'preorder', 0, self::BRAND,
                'مصباح أرضي بإضاءة دافئة وقاعدة معدنية ثقيلة تمنع الانقلاب، يعمل بلمبة LED موفّرة للطاقة (مرفقة).',
                "الارتفاع | 165 سم\nالخامة | معدن وقماش\nاللون | أسود وكريمي\nالإضاءة | LED دافئ 9 واط\nالتوصيل | متاح بعد 3 أسابيع (طلب مسبق)\nالضمان | سنة"],
            ['سدرة خزانة عرض', 'decor', 'cabinet', 2890, 'WK-CAB-305', 'out_of_stock', 0, self::BRAND,
                'خزانة عرض بواجهة زجاجية مقسّمة وأرفف قابلة للتعديل لعرض التحف والأواني، بإطار خشبي متين.',
                "الأبعاد | 90 × 40 × 180 سم\nالخامة | خشب زان وزجاج مقسّى\nاللون | بني داكن\nالأرفف | 3 قابلة للتعديل\nالإقفال | نعم\nالضمان | سنتان"],
            ['ورّاق مكتبة جدارية', 'decor', 'shelf', 1590, 'WK-SHF-122', 'in_stock', 0, self::BRAND,
                'مكتبة مفتوحة بأربعة رفوف تتسع لمئات الكتب، تُثبّت بالجدار بأدوات أمان مرفقة وتتناسب مع الغرف الصغيرة.',
                "الأبعاد | 120 × 30 × 180 سم\nالخامة | خشب زان وسنديان\nاللون | عسلي\nالرفوف | 4\nالحمولة لكل رف | 25 كجم\nالضمان | سنتان"],
        ];
        $pos = 0;
        foreach ($rows as [$title, $c, $i, $price, $sku, $av, $feat, $brand, $desc, $specs]) {
            $repo->save(null, [
                'id' => ++$pos, 'title' => $title, 'description' => $desc, 'price' => $price, 'category_id' => $cat[$c], 'image' => $img[$i] ?? null,
                'link' => null, 'featured' => $feat, 'active' => 1, 'position' => $pos,
                'brand' => $brand, 'sku' => $sku, 'availability' => $av, 'specs' => $specs,
            ]);
        }
    }

    /** A few fictional orders spread over the last two weeks, so the dashboard has something to show. */
    private function inquiries(): void
    {
        $repo = new \App\Repositories\InquiryRepository();
        $rows = [
            ['ليلى القحطاني', 1, 'new', 0, 'أحتاج التوصيل إلى جدة، هل يتوفر باللون الأخضر؟'],
            ['عبدالله الحربي', 2, 'new', 0, ''],
            ['نورة السبيعي', 3, 'new', 1, 'نحتاج كرسيين لمكتب الشركة، هل يوجد خصم كمية؟'],
            ['فيصل العتيبي', 4, 'done', 2, ''],
            ['مها الدوسري', 1, 'done', 3, 'تم الاتفاق على موعد التركيب.'],
            ['سلطان الشمري', 5, 'done', 5, ''],
            ['هند الغامدي', 8, 'cancelled', 6, 'غيّرت رأيي، شكرًا.'],
            ['ماجد الزهراني', 2, 'done', 7, ''],
            ['ريم المطيري', 4, 'done', 9, ''],
            ['خالد البقمي', 3, 'done', 9, 'نريد 3 كراسي للمكتب.'],
            ['أمل الشهري', 5, 'done', 11, ''],
            ['بدر السلمي', 1, 'done', 12, ''],
        ];
        foreach ($rows as $i => [$name, $item, $st, $daysAgo, $msg]) {
            $repo->create([
                'kind' => 'order', 'item_id' => $item, 'name' => $name, 'phone' => '+96650' . str_pad((string) (1000000 + $i * 37119), 7, '0'),
                'message' => $msg ?: null, 'status' => $st, 'code' => bin2hex(random_bytes(10)),
                'created_at' => date('Y-m-d H:i:s', time() - $daysAgo * 86400 - ($i * 4100) % 40000),
            ]);
        }
    }

    private function pages(array $img): void
    {
        $pages = new PageService();
        $blocks = new BlockService();

        $home = $pages->create('الرئيسية', 'home', published: true, home: true);
        $blocks->add($home, 'hero', [
            'headline' => 'أثاث خشبي يدوم لأجيال', 'subheadline' => 'تصاميم عصرية بخامات طبيعية، مصنوعة بعناية وتصلك مركّبة حتى باب بيتك.',
            'image' => $img['hero'] ?? '', 'layout' => 'split', 'cta_label' => 'تصفّح المنتجات',
        ]);
        $blocks->add($home, 'stats', ['list' => "12+ | سنة خبرة\n850 | بيت مؤثث\n2 | سنتا ضمان"]);
        $blocks->add($home, 'features', ['title' => 'لماذا نحن', 'list' => "🌳 | خشب طبيعي | خامات مختارة بعناية.\n🚚 | توصيل وتركيب | حتى باب بيتك.\n🛡️ | ضمان | حتى سنتين."]);
        $blocks->add($home, 'items', ['title' => 'أحدث المنتجات', 'source' => 'featured', 'limit' => '6']);
        $blocks->add($home, 'faq', ['title' => 'أسئلة شائعة', 'list' => "هل التوصيل مجاني؟ | داخل المدينة نعم.\nهل يمكن تفصيل مقاس خاص؟ | نعم، أرسل لنا المقاس."]);
        $blocks->add($home, 'contact', ['title' => 'تواصل معنا', 'intro' => 'نرد خلال يوم عمل.', 'show_form' => '1']);

        $about = $pages->create('من نحن', 'about', published: true, inNav: true);
        $blocks->add($about, 'heading', ['text' => 'لماذا واحة الخشب؟', 'level' => 'h1']);
        $blocks->add($about, 'text', ['body' => 'نصنع كل قطعة بحيث تبقى جميلة ومتينة لسنوات طويلة.']);
        $blocks->add($about, 'table', ['rows' => "الخدمة | المدة\nالتوصيل | 3–5 أيام\nالتركيب | في نفس اليوم"]);
    }
}
