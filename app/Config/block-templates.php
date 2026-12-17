<?php
declare(strict_types=1);

/**
 * Ready templates shown when adding an element. Key = block type (its variants),
 * or "sections" for ready groups of blocks. Each template: [name, [[type, data, width?], …]].
 * The texts are placeholders the owner replaces — never invented facts or reviews.
 */
$features = "✨ | الميزة الأولى | اشرحها في جملة.\n🤝 | الميزة الثانية | اشرحها في جملة.\n✅ | الميزة الثالثة | اشرحها في جملة.";

return [
    'heading' => [
        ['عنوان قسم', [['heading', ['text' => 'عنوان القسم', 'level' => 'h2']]]],
        ['عنوان رئيسي', [['heading', ['text' => 'عنوان الصفحة', 'level' => 'h1']]]],
        ['عنوان صغير', [['heading', ['text' => 'عنوان فرعي', 'level' => 'h3']]]],
    ],
    'text' => [
        ['فقرة', [['text', ['body' => 'اكتب نصك هنا. فقرة قصيرة وواضحة تُقرأ بسهولة.']]]],
        ['عمودان', [['text', ['body' => 'النص الأول.'], 'half'], ['text', ['body' => 'النص الثاني.'], 'half']]],
    ],
    'image' => [
        ['صورة كاملة', [['image', []]]],
        ['صورتان', [['image', [], 'half'], ['image', [], 'half']]],
        ['ثلاث صور', [['image', [], 'third'], ['image', [], 'third'], ['image', [], 'third']]],
    ],
    'button' => [
        ['زر ممتلئ', [['button', ['text' => 'تواصل معنا', 'url' => '#contact', 'style' => 'primary']]]],
        ['زر مفرّغ', [['button', ['text' => 'اعرف المزيد', 'url' => '#contact', 'style' => 'outline-primary']]]],
    ],
    'table' => [
        ['قائمة أسعار', [['table', ['rows' => "الخدمة | السعر\nالخدمة الأولى | —\nالخدمة الثانية | —", 'header' => 'yes']]]],
        ['معلومات', [['table', ['rows' => "البند | التفاصيل\nالبند الأول | التفاصيل", 'header' => 'no']]]],
    ],
    'divider' => [
        ['خط', [['divider', ['style' => 'line']]]],
        ['مسافة', [['divider', ['style' => 'space']]]],
    ],
    'form' => [['فورم', [['form', []]]]],
    'order' => [['زر طلب', [['order', ['title' => 'اسم ما يُطلب', 'body' => 'وصف قصير لما يحصل عليه الزبون.']]]]],
    'slider' => [['سلايدر', [['slider', []]]]],
    'hero' => [
        ['في الوسط', [['hero', ['headline' => 'عنوان كبير يلخّص نشاطك', 'subheadline' => 'جملة تشرح ما تقدّمه.', 'layout' => 'center', 'cta_label' => 'تواصل معنا', 'cta_url' => '#contact']]]],
        ['بجانب صورة (تضيفها)', [['hero', ['headline' => 'عنوان كبير يلخّص نشاطك', 'subheadline' => 'جملة تشرح ما تقدّمه، وبجانبها صورة.', 'layout' => 'split', 'cta_label' => 'تواصل معنا', 'cta_url' => '#contact']]]],
    ],
    'features' => [
        ['ثلاث مزايا', [['features', ['title' => 'لماذا نحن', 'list' => $features]]]],
        ['خطوات العمل', [['features', ['title' => 'كيف نعمل', 'list' => "1️⃣ | تواصل معنا | صف ما تحتاجه.\n2️⃣ | نتفق | على التفاصيل والموعد.\n3️⃣ | ننفّذ | ونسلّمك العمل."]]]],
    ],
    'stats' => [['ثلاثة أرقام', [['stats', ['list' => "00 | سنة خبرة\n00 | عميل\n00 | مشروع"]]]]],
    'items' => [
        ['أحدث العناصر', [['items', ['title' => 'أحدث ما لدينا', 'source' => 'all', 'limit' => '6']]]],
        ['المميّزة فقط', [['items', ['title' => 'مختارات', 'source' => 'featured', 'limit' => '3']]]],
    ],
    'gallery' => [['معرض', [['gallery', ['title' => 'من أعمالنا']]]]],
    'testimonials' => [['رأيان', [['testimonials', ['title' => 'قالوا عنا', 'list' => "اسم العميل | اكتب رأيه هنا.\nاسم العميل | اكتب رأيه هنا."]]]]],
    'faq' => [['أسئلة', [['faq', ['title' => 'أسئلة شائعة', 'list' => "سؤال يتكرر من زبائنك؟ | اكتب الجواب هنا.\nسؤال آخر؟ | جوابه."]]]]],
    'hours' => [['أيام الأسبوع', [['hours', ['title' => 'ساعات العمل', 'list' => "الأحد – الخميس | أضف الوقت\nالجمعة والسبت | أضف الوقت"]]]]],
    'cta' => [['صندوق دعوة', [['cta', ['title' => 'جاهز للبدء؟', 'text' => 'راسلنا ونرد عليك.', 'button' => 'تواصل معنا', 'url' => '#contact']]]]],
    'contact' => [
        ['مع نموذج', [['contact', ['title' => 'تواصل معنا', 'show_form' => '1']]]],
        ['بيانات فقط', [['contact', ['title' => 'تواصل معنا', 'show_form' => '0']]]],
    ],
    'sections' => [
        ['صورة ونص', [['image', [], 'half'], ['text', ['body' => "من نحن\nاكتب هنا قصة نشاطك في بضعة أسطر."], 'half']]],
        ['نص وصورة', [['text', ['body' => 'اشرح هنا خدمتك في بضعة أسطر.'], 'half'], ['image', [], 'half']]],
        ['خدمات ثم دعوة', [['features', ['title' => 'ماذا نقدّم', 'list' => $features]], ['cta', ['title' => 'تحتاج خدمة؟', 'button' => 'تواصل معنا', 'url' => '#contact']]]],
        ['أسئلة ثم تواصل', [['faq', ['title' => 'أسئلة شائعة', 'list' => "سؤال يتكرر؟ | الجواب."]], ['contact', ['title' => 'تواصل معنا', 'show_form' => '1']]]],
    ],
];
