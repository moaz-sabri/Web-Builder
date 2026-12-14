<?php
declare(strict_types=1);

/**
 * Landing-page section types. The admin form is generated from this schema (DRY),
 * and each type renders with templates/sections/<type>.php.
 *
 * field kinds: text | textarea | url | image | images | select | number | lines
 * lines: one entry per line, columns separated by "|" (cols = column labels).
 */
return [
    'hero' => [
        'label' => 'الغلاف الرئيسي',
        'fields' => [
            'headline' => ['text', 'العنوان الرئيسي'],
            'subheadline' => ['textarea', 'نص تعريفي'],
            'image' => ['image', 'صورة الخلفية'],
            'layout' => ['select', 'التخطيط', ['center' => 'وسط', 'split' => 'نص + صورة']],
            'cta_label' => ['text', 'نص الزر'],
            'cta_url' => ['url', 'رابط الزر (فارغ = قائمة العناصر)'],
        ],
        'defaults' => ['headline' => 'مرحبًا بكم', 'subheadline' => 'عرّف زوّارك بنشاطك في جملتين.', 'layout' => 'center'],
    ],
    'about' => [
        'label' => 'من نحن',
        'fields' => [
            'body' => ['textarea', 'النص'],
            'image' => ['image', 'صورة'],
            'bullets' => ['lines', 'نقاط مختصرة', ['النقطة']],
        ],
        'defaults' => ['body' => 'اكتب هنا قصتك: من أنت وماذا تقدّم.'],
    ],
    'stats' => [
        'label' => 'أرقام',
        'fields' => ['list' => ['lines', 'الأرقام', ['الرقم', 'الوصف']]],
        'defaults' => ['list' => [['10+', 'سنوات خبرة'], ['500', 'عميل'], ['24/7', 'دعم']]],
    ],
    'features' => [
        'label' => 'مزايا / خدمات',
        'fields' => [
            'intro' => ['textarea', 'مقدمة'],
            'list' => ['lines', 'القائمة', ['أيقونة (إيموجي)', 'العنوان', 'الوصف']],
        ],
        'defaults' => ['list' => [['⭐', 'جودة عالية', 'نهتم بأدق التفاصيل.'], ['⚡', 'سرعة', 'التزام بالمواعيد.'], ['🤝', 'ثقة', 'نتعامل بشفافية.']]],
    ],
    'items' => [
        'label' => 'قائمة العناصر',
        'fields' => [
            'intro' => ['textarea', 'مقدمة'],
            'source' => ['select', 'المعروض', ['featured' => 'المميّزة فقط', 'all' => 'الكل']],
            'limit' => ['number', 'الحد الأقصى'],
        ],
        'defaults' => ['source' => 'all', 'limit' => 6],
    ],
    'gallery' => [
        'label' => 'معرض صور',
        'fields' => ['images' => ['images', 'الصور']],
        'defaults' => ['images' => []],
    ],
    'testimonials' => [
        'label' => 'آراء العملاء',
        'fields' => ['list' => ['lines', 'الآراء', ['الاسم', 'الرأي']]],
        'defaults' => ['list' => [['عميل', 'تجربة ممتازة وخدمة راقية.']]],
    ],
    'faq' => [
        'label' => 'أسئلة شائعة',
        'fields' => ['list' => ['lines', 'الأسئلة', ['السؤال', 'الجواب']]],
        'defaults' => ['list' => [['كيف أتواصل معكم؟', 'عبر النموذج أدناه أو الواتساب.']]],
    ],
    'hours' => [
        'label' => 'ساعات العمل',
        'fields' => ['list' => ['lines', 'الأيام', ['اليوم', 'الوقت']]],
        'defaults' => ['list' => [['السبت - الخميس', '09:00 - 18:00'], ['الجمعة', 'مغلق']]],
    ],
    'cta' => [
        'label' => 'دعوة لاتخاذ إجراء',
        'fields' => [
            'text' => ['textarea', 'النص'],
            'button' => ['text', 'نص الزر'],
            'url' => ['url', 'الرابط'],
        ],
        'defaults' => ['text' => 'جاهزون لخدمتك.', 'button' => 'تواصل معنا', 'url' => '#contact'],
    ],
    'contact' => [
        'label' => 'التواصل',
        'fields' => [
            'intro' => ['textarea', 'مقدمة'],
            'show_form' => ['select', 'نموذج الطلب/الرسالة', ['1' => 'إظهار', '0' => 'إخفاء']],
        ],
        'defaults' => ['intro' => 'يسعدنا تواصلك معنا.', 'show_form' => '1'],
    ],
];
