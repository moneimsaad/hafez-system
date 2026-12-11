<?php

return [
    'preview_mode' => (bool) env('KNOWLEDGE_PREVIEW_MODE', false),

    'public_author' => [
        'name' => 'منعم سعد',
        'linkedin_url' => 'https://www.linkedin.com/in/moneimbadr/',
        'article_slugs' => [
            'planning-quran-memorization-competition',
            'quran-competition-memorization-levels',
            'online-registration-for-quran-contests',
            'paper-to-digital-quran-competition-management',
            'forming-quran-competition-committees',
            'fair-score-evaluation-rubric',
            'announcing-quran-competition-results',
            'digital-certificates-and-verification',
            'quran-competition-organization-checklist',
            'quran-competition-organization-mistakes',
            'competition-day-operations',
            'participant-data-minimization',
            'post-competition-archive',
        ],
    ],

    'categories' => [
        'competition-organization' => 'تنظيم المسابقات',
        'registration-management' => 'إدارة التسجيلات',
        'memorization-levels' => 'مستويات الحفظ',
        'judging-committees' => 'لجان التحكيم',
        'scoring' => 'التقييم والدرجات',
        'results-recognition' => 'النتائج والتكريم',
        'tools-and-templates' => 'الأدوات والنماذج',
    ],
];
