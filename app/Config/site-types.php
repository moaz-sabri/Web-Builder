<?php
declare(strict_types=1);

/**
 * Site types (presets). Pick one at setup; it only sets labels and behaviour.
 * Everything is editable later from the admin panel. Add a new type by adding one entry here.
 *
 * blocks: the ready home page of a new site, as [block type, data]; the owner edits or removes them.
 *
 * inquiry: message (contact only) | order (name, phone, quantity, notes) | booking (name, phone, date, time)
 */
return [
    'portfolio' => [
        'schema' => 'CreativeWork',   // schema.org type used for item pages
        'label' => 'معرض أعمال',
        'item' => 'عمل', 'items' => 'الأعمال', 'inquiry' => 'message', 'prices' => false,
        'cta' => 'اطلب مشروعك',
        'blocks' => [
            ['hero', ['subheadline' => 'عرّف زوّارك بعملك في جملتين.', 'cta_label' => 'اطلب مشروعك', 'cta_url' => '#contact']],
            ['items', ['title' => 'أحدث الأعمال']],
            ['cta', ['title' => 'لديك فكرة مشروع؟', 'text' => 'أخبرنا عنها ونعود إليك.', 'button' => 'راسلنا', 'url' => '#contact']],
            ['contact', ['title' => 'تواصل معنا', 'show_form' => '1']],
        ],
    ],
    'shop' => [
        'schema' => 'Product',   // schema.org type used for item pages
        'label' => 'متجر بسيط',
        'item' => 'منتج', 'items' => 'المنتجات', 'inquiry' => 'order', 'prices' => true,
        'cta' => 'اطلب الآن',
        'blocks' => [
            ['hero', ['subheadline' => 'عرّف زوّارك بمتجرك في جملتين.', 'cta_label' => 'تصفّح المنتجات']],
            ['items', ['title' => 'أحدث المنتجات']],
            ['features', ['title' => 'لماذا الشراء منا', 'list' => "✨ | الميزة الأولى | اشرحها في جملة.\n🤝 | الميزة الثانية | اشرحها في جملة.\n✅ | الميزة الثالثة | اشرحها في جملة."]],
            ['faq', ['title' => 'أسئلة شائعة', 'list' => "سؤال يتكرر من زبائنك؟ | اكتب الجواب هنا."]],
            ['contact', ['title' => 'تواصل معنا', 'show_form' => '1']],
        ],
    ],
    'booking' => [
        'schema' => 'Service',   // schema.org type used for item pages
        'label' => 'مواعيد وحجوزات',
        'item' => 'خدمة', 'items' => 'الخدمات', 'inquiry' => 'booking', 'prices' => true,
        'cta' => 'احجز موعدًا',
        'blocks' => [
            ['hero', ['subheadline' => 'عرّف زوّارك بخدماتك في جملتين.', 'cta_label' => 'احجز موعدًا', 'cta_url' => '#contact']],
            ['items', ['title' => 'خدماتنا']],
            ['hours', ['title' => 'ساعات العمل', 'list' => "الأحد – الخميس | أضف الوقت\nالجمعة والسبت | أضف الوقت"]],
            ['contact', ['title' => 'تواصل معنا', 'show_form' => '1']],
        ],
    ],
    'business' => [
        'schema' => 'Service',   // schema.org type used for item pages
        'label' => 'موقع تعريفي',
        'item' => 'خدمة', 'items' => 'الخدمات', 'inquiry' => 'message', 'prices' => false,
        'cta' => 'تواصل معنا',
        'blocks' => [
            ['hero', ['subheadline' => 'عرّف زوّارك بنشاطك في جملتين.', 'cta_label' => 'تواصل معنا', 'cta_url' => '#contact']],
            ['features', ['title' => 'ماذا نقدّم', 'list' => "✨ | الميزة الأولى | اشرحها في جملة.\n🤝 | الميزة الثانية | اشرحها في جملة.\n✅ | الميزة الثالثة | اشرحها في جملة."]],
            ['items', ['title' => 'خدماتنا']],
            ['faq', ['title' => 'أسئلة شائعة', 'list' => "سؤال يتكرر من زبائنك؟ | اكتب الجواب هنا."]],
            ['contact', ['title' => 'تواصل معنا', 'show_form' => '1']],
        ],
    ],
];
