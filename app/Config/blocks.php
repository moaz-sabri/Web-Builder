<?php
declare(strict_types=1);

/**
 * Block types (`help` is shown on the admin guide page). A new block = one entry here + templates/blocks/<type>.twig.
 * field kinds: text | textarea | url | image | images | form | select (third element = options, first is the default;
 * for other kinds it is an optional hint shown under the field)
 */
return [
    'heading' => [
        'label' => 'عنوان',
        'icon' => 'b-heading',
        'help' => 'عنوان لقسم أو للصفحة.',
        'fields' => [
            'text' => ['text', 'النص'],
            'level' => ['select', 'الحجم', ['h2' => 'كبير', 'h1' => 'رئيسي', 'h3' => 'صغير']],
        ],
    ],
    'text' => [
        'label' => 'نص',
        'icon' => 'b-text',
        'help' => 'فقرة نصية.',
        'fields' => ['body' => ['textarea', 'النص']],
    ],
    'image' => [
        'label' => 'صورة',
        'icon' => 'b-image',
        'help' => 'صورة واحدة مع وصفها.',
        'fields' => [
            'src' => ['image', 'الصورة'],
            'alt' => ['text', 'وصف الصورة'],
        ],
    ],
    'button' => [
        'label' => 'زر',
        'icon' => 'b-button',
        'help' => 'زر يفتح صفحة أو رابطًا أو اتصالًا.',
        'fields' => [
            'text' => ['text', 'نص الزر'],
            'url' => ['url', 'الرابط', 'مثل /about أو https://… أو tel:…'],
            'style' => ['select', 'الشكل', ['primary' => 'ممتلئ', 'outline-primary' => 'مفرّغ']],
        ],
    ],
    'table' => [
        'label' => 'جدول',
        'icon' => 'b-table',
        'help' => 'جدول تكتبه سطرًا سطرًا.',
        'fields' => [
            'rows' => ['textarea', 'الصفوف', 'كل سطر صف، وافصل بين الخلايا بالرمز |'],
            'header' => ['select', 'الصف الأول', ['yes' => 'عناوين الأعمدة', 'no' => 'صف عادي']],
        ],
    ],
    'divider' => [
        'label' => 'فاصل',
        'icon' => 'b-divider',
        'help' => 'خط أو مسافة بين قسمين.',
        'fields' => ['style' => ['select', 'الشكل', ['line' => 'خط', 'space' => 'مسافة']]],
    ],
    'form' => [
        'label' => 'فورم',
        'icon' => 'b-form',
        'help' => 'يعرض فورمًا صممته من «الفورمات».',
        'fields' => ['form_id' => ['form', 'الفورم', 'تُنشأ الفورمات من قائمة «الفورمات»']],
    ],
    'order' => [
        'label' => 'زر طلب',
        'icon' => 'b-order',
        'help' => 'شيء واحد يطلبه الزبون (وجبة، خدمة، منتج) مع بياناته، ويتابع طلبه برمز QR.',
        'fields' => [
            'title' => ['text', 'ما الذي يُطلب', 'مثل: كرسي خشبي'],
            'body' => ['textarea', 'وصف قصير', ''],
            'price' => ['text', 'السعر (اختياري)', ''],
            'button' => ['text', 'نص الزر', 'اطلب الآن'],
        ],
    ],
    'slider' => [
        'label' => 'سلايدر صور',
        'icon' => 'b-slider',
        'help' => 'صور تُسحب يمينًا ويسارًا.',
        'fields' => [
            'images' => ['images', 'الصور', 'حتى 12 صورة، ويمكن رفعها على دفعات'],
            'alt' => ['text', 'وصف الصور'],
        ],
    ],
    'hero' => [
        'label' => 'غلاف',
        'icon' => 'b-hero',
        'help' => 'أول ما يراه الزائر: عنوان كبير وصورة وزر.',
        'fields' => [
            'headline' => ['text', 'العنوان الرئيسي'],
            'subheadline' => ['textarea', 'نص تعريفي'],
            'image' => ['image', 'الصورة'],
            'layout' => ['select', 'التخطيط', ['center' => 'وسط، والصورة خلفية', 'split' => 'نص بجانب الصورة']],
            'cta_label' => ['text', 'نص الزر'],
            'cta_url' => ['url', 'رابط الزر', 'فارغ = قائمة العناصر'],
        ],
    ],
    'features' => [
        'label' => 'مزايا / خدمات',
        'icon' => 'b-features',
        'help' => 'بطاقات قصيرة لمزاياك أو خدماتك.',
        'fields' => [
            'title' => ['text', 'العنوان (اختياري)'],
            'list' => ['textarea', 'القائمة', 'كل سطر: إيموجي | العنوان | الوصف'],
        ],
    ],
    'stats' => [
        'label' => 'أرقام',
        'icon' => 'b-stats',
        'help' => 'أرقام بارزة، مثل سنوات الخبرة.',
        'fields' => [
            'list' => ['textarea', 'الأرقام', 'كل سطر: الرقم | الوصف'],
        ],
    ],
    'items' => [
        'label' => 'قائمة العناصر',
        'icon' => 'b-items',
        'help' => 'يعرض تلقائيًا ما أضفته من عناصر.',
        'fields' => [
            'title' => ['text', 'العنوان (اختياري)'],
            'source' => ['select', 'المعروض', ['all' => 'الكل', 'featured' => 'المميّزة فقط']],
            'limit' => ['select', 'العدد', ['6' => '6', '3' => '3', '12' => '12']],
        ],
    ],
    'gallery' => [
        'label' => 'معرض صور',
        'icon' => 'b-gallery',
        'help' => 'شبكة صور تفتح بالحجم الكامل.',
        'fields' => [
            'title' => ['text', 'العنوان (اختياري)'],
            'images' => ['images', 'الصور', 'حتى 12 صورة، ويمكن رفعها على دفعات'],
        ],
    ],
    'testimonials' => [
        'label' => 'آراء العملاء',
        'icon' => 'b-testimonials',
        'help' => 'كلام عملائك بأسمائهم.',
        'fields' => [
            'title' => ['text', 'العنوان (اختياري)'],
            'list' => ['textarea', 'الآراء', 'كل سطر: الاسم | الرأي'],
        ],
    ],
    'faq' => [
        'label' => 'أسئلة شائعة',
        'icon' => 'b-faq',
        'help' => 'أسئلة تنفتح أجوبتها بالضغط.',
        'fields' => [
            'title' => ['text', 'العنوان (اختياري)'],
            'list' => ['textarea', 'الأسئلة', 'كل سطر: السؤال | الجواب'],
        ],
    ],
    'hours' => [
        'label' => 'ساعات العمل',
        'icon' => 'b-hours',
        'help' => 'أيام العمل وأوقاته.',
        'fields' => [
            'title' => ['text', 'العنوان (اختياري)'],
            'list' => ['textarea', 'الأيام', 'كل سطر: اليوم | الوقت'],
        ],
    ],
    'cta' => [
        'label' => 'دعوة لإجراء',
        'icon' => 'b-cta',
        'help' => 'صندوق ملوّن يدعو الزائر لخطوة واحدة.',
        'fields' => [
            'title' => ['text', 'العنوان'],
            'text' => ['textarea', 'النص'],
            'button' => ['text', 'نص الزر'],
            'url' => ['url', 'الرابط'],
        ],
    ],
    'contact' => [
        'label' => 'بيانات التواصل',
        'icon' => 'b-contact',
        'help' => 'هاتفك وبريدك وعنوانك من الإعدادات، مع نموذج اختياري.',
        'fields' => [
            'title' => ['text', 'العنوان (اختياري)'],
            'intro' => ['textarea', 'مقدمة', 'الهاتف والبريد والعنوان تأتي من الإعدادات'],
            'show_form' => ['select', 'نموذج الطلب أو الرسالة', ['1' => 'إظهار', '0' => 'إخفاء']],
        ],
    ],
];
