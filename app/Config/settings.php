<?php
declare(strict_types=1);

/** Default site settings (stored in the `settings` table; editable from the admin). */
return [
    'site_type' => 'business',
    'name' => 'اسم موقعك',
    'tagline' => 'شعارك الترويجي هنا',
    'logo' => '',
    'lang' => 'ar',            // ar (RTL) | en (LTR)
    'currency' => 'ر.س',
    'primary' => '#0d6efd',
    'accent' => '#ff7a1a',
    'theme' => 'light',        // light | dark | auto
    'radius' => 'md',          // none | sm | md | lg
    'phone' => '', 'whatsapp' => '', 'email' => '', 'address' => '', 'map_url' => '',
    'instagram' => '', 'facebook' => '', 'x' => '', 'tiktok' => '', 'youtube' => '',
    'footer' => '',
    'meta_description' => '',
    // SEO / structured data
    'legal_name' => '',        // registered company name (Organization schema)
    'currency_code' => 'SAR',  // ISO 4217, used in Offer.priceCurrency
    'city' => '', 'country' => 'SA',   // country = ISO 3166-1 alpha-2
];
