<?php

namespace App\Http\Controllers;

use App\Services\SeoMetadata;
use Illuminate\Http\Response;

class FeaturePageController extends Controller
{
    private const PAGES = [
        'competition-management' => [
            'title' => 'إدارة مسابقات حفظ القرآن الكريم',
            'seo_title' => 'إدارة مسابقات حفظ القرآن | سيستم حافظ',
            'description' => 'نظّم مسابقة حفظ القرآن من إعداد المستويات والتسجيل إلى اللجان والتقييم والنتائج والشهادات في مكان واحد.',
            'intro' => 'نظّم دورة المسابقة من لوحة واحدة، مع إعداد تفاصيل المسابقة ومستوياتها ومتابعة انتقالها بين التسجيل والتقييم والنتائج.',
            'capabilities' => ['إنشاء مسابقات وتحديد بياناتها ومواعيدها ونطاق النشر.', 'ربط مستويات الحفظ وشروط المشاركة بكل مسابقة.', 'متابعة التسجيلات واللجان والتقييمات والنتائج.', 'إصدار شهادات مسجلة والتحقق منها وفق صلاحيات النظام.'],
            'related' => ['registration', 'judging', 'results-reports', 'certificates'],
        ],
        'registration' => [
            'title' => 'التسجيل الإلكتروني للمتسابقين',
            'seo_title' => 'إدارة تسجيل المتسابقين | سيستم حافظ',
            'description' => 'استقبل طلبات المشاركة عبر صفحة التسجيل العامة، وراجع الطلبات وتابع حالتها من حساب المنظم.',
            'intro' => 'وفّر للمتسابق رابطًا عامًا للتقديم، ثم راجع الطلبات من لوحة المنظم مع متابعة الحالة دون مشاركة بيانات المتقدمين في صفحات التسويق.',
            'capabilities' => ['نموذج عام مرتبط بمسابقة ومستوى متاحين.', 'عرض طلبات التسجيل ومراجعتها من حساب مخوّل.', 'رقم تسجيل يمكن للمتقدم استخدامه لمتابعة الطلب.', 'صفحات المتابعة والنجاح مستبعدة من الفهرسة.'],
            'related' => ['competition-management', 'judging', 'results-reports'],
        ],
        'judging' => [
            'title' => 'إدارة لجان التحكيم',
            'seo_title' => 'إدارة لجان تحكيم المسابقات | سيستم حافظ',
            'description' => 'رتّب لجان المسابقة وأسند الحكام والمتسابقين، ثم تابع إدخال التقييمات ضمن صلاحيات الحساب.',
            'intro' => 'نظّم أعضاء اللجنة والمتسابقين المسندين إليها، وحافظ على ارتباط التقييم بالمسابقة والمشارك من خلال سير العمل الحالي.',
            'capabilities' => ['إنشاء لجان مرتبطة بالمسابقة ومستوياتها.', 'إسناد الحكام وإدارة المتسابقين ضمن الصلاحيات الحالية.', 'إدخال التقييمات ومراجعتها قبل اعتماد النتائج.', 'سجلّات النظام تحفظ الارتباطات؛ لا تشارك بيانات المشاركين في المحتوى العام.'],
            'related' => ['competition-management', 'registration', 'results-reports'],
        ],
        'results-reports' => [
            'title' => 'التقييم والنتائج والتقارير',
            'seo_title' => 'إدارة تقييم ونتائج المسابقات | سيستم حافظ',
            'description' => 'تابع تقييمات المسابقة ونتائجها وتقاريرها من داخل لوحة المنظم، مع إبقاء تفاصيل الحسابات محمية.',
            'intro' => 'انتقل من إدخال درجات المتسابقين ومراجعتها إلى النتائج والتقارير في المسارات المصرح بها للمنظم.',
            'capabilities' => ['إدخال درجات التقييم وحساب النتيجة وفق قواعد المسابقة.', 'مراجعة النتائج قبل اعتمادها.', 'عرض تقارير مرتبطة بمسابقات الحساب.', 'تصدير معلومات تخص الجهة المنظمة عبر الوظائف المصرح بها.'],
            'related' => ['competition-management', 'judging', 'certificates'],
        ],
        'certificates' => [
            'title' => 'إصدار شهادات التقدير والتحقق منها',
            'seo_title' => 'شهادات مسابقات حفظ القرآن | سيستم حافظ',
            'description' => 'أصدر شهادات مرتبطة بنتائج المسابقة، واعرض صفحة تحقق واحدة لا تكشف نتائج الأفراد لمحركات البحث.',
            'intro' => 'تُربط الشهادة بسجل الإصدار، ويمكن عرضها والتحقق منها عبر المسار العام المخصص. تظل صلاحيات التنزيل وبيانات الأفراد محمية.',
            'capabilities' => ['إصدار شهادة مرتبطة بنتيجة معتمدة.', 'عرض الرقم والتاريخ والبيانات الرسمية من سجل النظام.', 'صفحة تحقق مشتركة لجميع الشهادات، دون إضافات فردية إلى sitemap.', 'المعاينة الفردية لا تُفهرس ولا تُعرض بياناتها في structured data.'],
            'related' => ['competition-management', 'results-reports'],
        ],
    ];

    public function show(string $feature): Response
    {
        abort_unless(isset(self::PAGES[$feature]), 404);
        $page = self::PAGES[$feature];
        $page['slug'] = $feature;
        $page['relatedPages'] = collect($page['related'])->map(fn (string $slug) => [
            'slug' => $slug,
            'title' => self::PAGES[$slug]['title'],
        ]);
        $page['breadcrumbs'] = [
            ['name' => 'الرئيسية', 'url' => app(SeoMetadata::class)->canonical('/')],
            ['name' => $page['title'], 'url' => app(SeoMetadata::class)->canonical('/features/'.$feature)],
        ];

        $indexable = app(SeoMetadata::class)->allowsIndexing();

        return response()->view('public.feature', $page)
            ->header('X-Robots-Tag', $indexable ? 'index, follow' : 'noindex, follow');
    }
}
