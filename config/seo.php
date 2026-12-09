<?php

return [
    // Keep the canonical origin configurable; the final production domain is owner-controlled.
    'base_url' => rtrim((string) (env('SEO_CANONICAL_BASE_URL') ?: env('APP_URL', 'http://localhost')), '/'),
    'indexing_enabled' => filter_var(env('SEO_INDEXING_ENABLED', true), FILTER_VALIDATE_BOOL),
    'site_name' => 'سيستم حافظ | Hafez System',
    'default_title' => 'سيستم حافظ | إدارة مسابقات حفظ القرآن الكريم',
    'default_description' => 'منصة عربية تساعد الجمعيات ومراكز التحفيظ ومنظمي المسابقات على إدارة التسجيل واللجان والتقييم والنتائج والشهادات.',
    'default_image' => '/brand/hafez-community-mark.png',
];
