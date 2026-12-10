# Hafez System — R3 Post-Launch Acceptance Report

تاريخ التحقق: 10 ديسمبر 2026 (Africa/Cairo)

## النتيجة التنفيذية

تم تجهيز المصدر المحلي لمراجعة R3 على الفرع `codex/hafez-clean-hostinger-release-20261209`. commit تغييرات الاعتماديات المحددة هو `601a86fb5174e45c5b3257a23a8c94b1b12c04e5`؛ تقارير الإغلاق مضافة إلى Git على الفرع نفسه. نجحت اختبارات Laravel والبناء وفحوص npm والمنصة. لم يُنشأ مرشح R3 ولم يُنشر؛ أداة التجهيز توقف صراحة عند `composer audit --no-dev`، كما لم تتوفر نسخة احتياطية كاملة موثوقة تشمل قاعدة الإنتاج. لذلك لا يصح اعتبار R3 جاهزًا للنشر.

لا تغيير في قاعدة الإنتاج أو ملفاتها أو إعداداتها في هذه الجولة. لم تُطبق migrations، ولم تُرسل أحداث أو رسائل اختبار خارجية، ولم يُفعّل IndexNow.

## مصفوفة القبول

| البند | الحالة | الدليل والنتيجة |
|---|---|---|
| مصدر R3 | COMPLETED محليًا | الفرع المذكور، commit `601a86fb5174e45c5b3257a23a8c94b1b12c04e5`، والشجرة نظيفة بعد توثيق هذا التقرير. التغييرات المحلية تشمل إصلاح حفظ إعدادات GA4، اختبارات sign_up، هيدر الهاتف، IndexNow الاختياري، وترقيات الاعتماديات المحددة. |
| ترحيلات قاعدة البيانات | VERIFIED | لا توجد migrations جديدة ضمن اختلاف المصدر المحلي عن مصدر R2 المنشور؛ لا يلزم تنفيذ ترحيل لهذا الإصدار. |
| Composer production updates | COMPLETED محليًا | `guzzlehttp/guzzle` 7.15.5→7.17.5، `guzzlehttp/promises` 2.5.3→2.6.2، `guzzlehttp/psr7` 2.13.1→2.13.7، `laravel/framework` 12.75.0→12.76.0، `nesbot/carbon` 3.13.2→3.15.2، وإضافة `symfony/polyfill-time` v1.42.0. لا تغيير في قيود `composer.json`. |
| اختبارات Laravel | COMPLETED | `php artisan test --compact`: 334 ناجحًا، 2,213 assertion، صفر إخفاق أو تخطٍ. شُغّل Mailpit محليًا على loopback فقط؛ التقط رسالة اختبار واحدة إلى عنوان `.test` ولم يرسل بريدًا خارجيًا. |
| بناء الواجهة | COMPLETED | `npm run build` ناجح. بقيت تحذيرات Vite المعروفة عن مسارات أصول الشهادة وخطوط Cairo التي تُحل في وقت التشغيل من `public`. |
| Composer validate/platform | COMPLETED | `composer validate --strict` و`composer check-platform-reqs` ناجحان محليًا مع PHP 8.4.12. سبق رصد PHP CLI 8.3.37 على Hostinger؛ قيود الحزم تتطلب PHP ^8.2، لكن لم تُثبت الحزمة الجديدة على المضيف. |
| Composer Audit | BLOCKED | كل من `composer audit` و`composer audit --no-dev` ينتهيان بالرمز 1 ويعرضان 33 advisory لحزمة Laravel (في المخرجات: 1 critical و2 high و27 medium و3 low). مراجعة بيانات GHSA الرسمية تبين أن معظمها له إصلاحات ضمن Laravel 12.75/12.76، لكن GHSA-4829-mfp9-g3rr يذكر إصلاحًا يبدأ عند 13.46 فقط. بحث المصدر المحلي لم يجد استعمالات `whereRelation()` أو `wherePivot()` أو `whereNot()` المرتبطة بهذا التنبيه، إلا أن فشل audit لم يُخفَ ولم يُتجاوز. أداة إنشاء الحزمة تشترط نجاح Composer production audit، ولذلك أوقفت إنشاء R3. |
| npm Audit | COMPLETED | `npm audit` و`npm audit --omit=dev`: صفر ثغرات. |
| Pint | PARTIAL | `vendor/bin/pint --test` على كامل الشجرة فشل لأن Pint اجتاز ملفات PHP قديمة ومخرجات كثيرة داخل `output/`، بما فيها ملفات غير معدلة. فحص الملفين المرتبطين بتغيير IndexNow (`PlatformArticleController.php` و`IndexNowArticleSubmissionTest.php`) نجح. لا توجد ملفات PHP معدلة في commit الاعتماديات الحالي. |
| git diff check | COMPLETED | `git diff --check` ناجح. |
| هيدر الصفحة الرئيسية على الهاتف | VERIFIED محليًا | Playwright على `/` بالمقاسات 360×800 و375×844 و390×844 و430×844 و768×900 و1024×900 و1440×1000؛ `scrollWidth` يساوي عرض viewport في كل حالة. زر القائمة يفتح ويعرض الروابط، والشعار وزرا الدخول/التسجيل ظاهرون. `/knowledge` و`/features/competition-management` لا يسببان overflow عند 390 و1440. لا تعديل تصميم في هذه الجولة. |
| أدلة الهيدر | COMPLETED محليًا | `output/playwright/hafez-r3-header-review-20261210/`: `home-mobile-360x800.png`, `home-mobile-390x844.png`, `home-mobile-menu-open-390x844.png`, `home-desktop-1440x1000.png`, و`knowledge-mobile-390x844.png`. |
| اختلاف المصدر عن R2 الإنتاجي | VERIFIED، غير منشور | خادم Hostinger ما زال يشير إلى `hafez-release-stage-20261210-r2/payload` ومصدره `708a2af40b91baf878deab4ac346782897267c45`. تغييرات GA4 والهيدر وIndexNow والاعتماديات المحلية ليست منشورة بهذا التحقق. |
| نسخة رجوع إنتاجية | BLOCKED | تعذر الوصول إلى hPanel عبر الجلسة/الأدوات المتاحة. عبر SSH قراءة فقط، ظهرت مجلدات نسخ سابقة؛ فحص metadata السابق لم يجد نسخة قاعدة بيانات كاملة موثوقة. لم تُنشأ نسخة جديدة ولم تُقرأ أسرار `.env` أو تُخرج بيانات. لا يمكن اعتماد نشر دون نسخة ملفات وإعدادات وقاعدة بيانات قابلة للتحقق. |
| إنشاء حزمة R3 | BLOCKED | لم يُنتج `output/release-candidate/hafez-hostinger-post-launch-r3/` لأن أداة `deployment/shared-hosting/prepare-package.ps1` ترفض متابعة الحزمة عند فشل `composer audit --no-dev`. لم تُستخدم آلية تتجاوز هذا الفحص. بقيت R1 وR2 كما هما. |
| نشر الإنتاج | BLOCKED | بوابة Composer Audit غير محسومة، لا توجد حزمة R3 سليمة اجتازت script، ونسخة الرجوع الكاملة غير مثبتة. لم يجرِ اتصال كتابة أو رفع أو استبدال ملفات على الإنتاج. |

## التحقق الحي للروابط — قراءة فقط

في 10 ديسمبر 2026:

| الطلب | النتيجة النهائية | التحويلات |
|---|---|---:|
| `https://hafez-system.com/` | 200 | 0 |
| `http://hafez-system.com/knowledge?source=r3-check&page=2` | 200 على HTTPS للنطاق الأساسي | 1 |
| `http://www.hafez-system.com/knowledge?source=r3-check&page=2` | 200 على HTTPS لنطاق www | 1 |
| `https://www.hafez-system.com/knowledge?source=r3-check&page=2` | 200 على www دون تحويل إلى الأصل | 0 |
| `/sitemap.xml` و`/robots.txt` على الأصل | 200 | 0 |

لا توجد حلقة تحويل، وتحويل HTTP إلى HTTPS يحافظ على المسار والاستعلام. لكن توحيد www إلى النطاق الأساسي ما زال غير مكتمل؛ لا تغييرات DNS/SSL/Hostinger ضمن هذه الجولة.

## الخدمات الخارجية وملاحظات التشغيل

- **Google Search Console وBing:** آخر دليل محفوظ يثبت قبول Sitemap واكتشاف 18 URL في كل خدمة، لكن تقارير الأداء كانت لا تزال قيد المعالجة. لم تُرسل خريطة أو طلبات فهرسة مجددًا.
- **GA4:** آخر تحقق حي محفوظ يثبت `page_view` بعد الموافقة. لا يوجد `sign_up` إنتاجي موثق، ولم تُرسل أحداث اصطناعية. لم تتغير إعدادات GA4.
- **IndexNow:** التنفيذ المحلي اختياري، لا يعمل دون مفتاح، ولا يرسل عند تعطيله. أُصلح منع الإرسال الزائد عند تحديث مقال بلا تغيير. لم يوضع مفتاح إنتاج ولم يُرسل طلب خارجي.
- **OTP:** المالك أكد نجاح رحلة التسجيل/رمز التحقق بنفسه؛ لم تُعَد الرحلة.
- **TLS:** آخر فحص محفوظ يقول إن شهادة TLS تغطي الأصل وwww. فحص HTTP الحالي يثبت أن `https://www` يظل على www؛ لا يثبت بذاته تفاصيل SAN ولم نغير الشهادة.
- **النسخ الدورية:** ما زالت تحتاج مراجعة hPanel من المالك/جلسة صالحة.

## ما يلزم قبل إعادة محاولة النشر

1. حسم تنبيه Laravel المتبقي مع الإصدار المدعوم وخطة التوافق؛ لا تنتقل إلى Laravel 13 دون اختبارات ترقية مستقلة.
2. إعادة تشغيل Composer Audit بعد تحديث مصدر advisories/الأداة عندما يكون ذلك متاحًا، أو توثيق تقييم أمني معتمد ومحدّد للفرع 12.x؛ لا تستخدم ignore أو suppression.
3. استعادة الوصول إلى hPanel والتحقق من النسخ الدورية، ثم إعداد نسخة رجوع خاصة متسقة تشمل الملفات والإعدادات وقاعدة البيانات والتحقق من سلامتها.
4. بعد نجاح الشروط، أعد إنشاء حزمة R3 بواسطة أداة النشر الرسمية، وطابق manifest وSHA-256 واختبرها معزولة قبل أي نشر.
5. نشر تغييرات R3 يحتاج مراجعة البصمة/الملفات المتأثرة وفحوص HTTPS بعد النشر. لا تغيّر DNS/SSL/www أو البريد أو الفهرسة في الخطوة ذاتها.

## مراجع تقييم الاعتماديات

- [Laravel GHSA-4829-mfp9-g3rr — Operator injection](https://github.com/laravel/framework/security/advisories/GHSA-4829-mfp9-g3rr)
- [Laravel GHSA-584h-q53v-xhgf — fixed at Laravel 12.76.0](https://github.com/laravel/framework/security/advisories/GHSA-584h-q53v-xhgf)
- [Laravel GHSA-95r9-r7qm-3h5q — fixed at Laravel 12.76.0](https://github.com/laravel/framework/security/advisories/GHSA-95r9-r7qm-3h5q)
- [Composer audit documentation](https://getcomposer.org/doc/03-cli.md#audit)

## تحديث نسخة الرجوع — 10 ديسمبر 2026

أُنشئت نسخة رجوع خاصة قبل أي نشر، خارج `public_html`، في:
`/home/u252966049/hafez-r3-predeploy-20261210-01/`.

| المكوّن | التحقق |
|---|---|
| مجلد النسخة | خارج webroot، صلاحيات 700 |
| ملفات R2 وentrypoint | `files.tar.gz`، 15,781,785 بايت، 8,253 مدخلًا، `tar -tzf` سليم؛ SHA-256: `372415c7afffb88ecb3beb0661e91ac2f42a8e0d32657d6e6ecbeef63c4c3abf` |
| قاعدة الإنتاج | `database.sql.gz`، 21,535 بايت؛ gzip سليم، 100,330 بايت بعد الفك، 27 عبارة إنشاء جدول؛ SHA-256: `c65d9405c9de0d818aee0c65b7e941f212c825929ee33c53f046996359dd3a5b` |
| Manifest | `MANIFEST.txt`؛ SHA-256: `6222b2bf7e9be4a56b8f0c51eec6d70ae1c40a0bbc8598da48404a942c8e91c1` |
| حماية النسخة | ملفات الأرشيف والـManifest بصلاحية 600. ملف بيانات اعتماد MySQL المؤقت أزيل بعد النسخ. لم تُنسخ كلمات مرور إلى التقرير أو الطرفية. |
| اختبار الاستعادة | لم يُنفذ؛ لا توجد بيئة DB معزولة على الخادم مخصصة لاختبار استعادة نسخة الإنتاج. سلامة الأرشيف المثبتة لا تعادل نجاح الاستعادة. |

هذا يحل فجوة **وجود نسخة ملفات ونسخة SQL قابلة لفحص السلامة** التي كانت مذكورة أعلاه، لكنه لا يثبت استعادة عملية ولا يغلق شرط التحقق من آلية الاستعادة. لا يزال النشر محظورًا بصورة مستقلة لأن `composer audit --no-dev` ما زال يفشل بـ33 advisory على `laravel/framework`، ولأن بوابة أداة الحزمة لا تسمح بإنشاء R3 عند هذه النتيجة. لم يُرفع أي ملف أو تُغيّر قاعدة الإنتاج.

## تحديث حسم Composer وإعادة قبول R3 محليًا — 10 ديسمبر 2026

مصفوفة الحالة السابقة أعلاه تسجل نتيجة الفحص قبل ترقية Laravel 13؛ هذا القسم هو الحالة اللاحقة التي تحل محل حالة Composer/R3 في تلك المصفوفة.

عولجت بوابة Composer بترقية Laravel محددة إلى أول إصدار من 13.x يتجاوز advisory المتبقي، لا بإخفاء التنبيهات. التغيير محلي فقط:

| العنصر | قبل | بعد |
|---|---:|---:|
| PHP constraint / solver platform | `^8.2` / 8.2.0 | `^8.3` / 8.3.0 |
| `laravel/framework` | 12.76.0 | 13.46.0 |
| `laravel/tinker` | 2.11.1 | 3.2.0 |
| Pest | 3.8.7 | 4.7.8 |
| Pest Laravel plugin | 3.2.0 | 4.1.0 |
| PHPUnit | 11.5.56 | 12.5.33 |

جرّت الترقية 85 تحديثًا تابعًا و5 حزم جديدة وإزالة 3 حزم لم تعد مطلوبة. حل Composer في نسخة تجريبية معزولة أولًا، ثم اجتازت الشجرة المحلية بعد التعديل `composer audit` و`composer audit --no-dev` بلا تحذيرات، و`composer validate --strict` و`composer check-platform-reqs`. التغيير الوحيد في الاختبارات هو استخدام `PreventRequestForgery` الجديد لتعطيل middleware في اختبارات IndexNow التي تختبر بيئة إنتاج مصطنعة.

الفحوص بعد الترقية: 334 اختبارًا ناجحًا، 2,213 assertion، صفر فشل أو تخطٍ؛ شُغل Mailpit داخل Docker على loopback `127.0.0.1:1025` فقط، وأُوقف بعد الاختبار. `npm run build` و`npm audit` و`npm audit --omit=dev` وPint للملف المعدل و`git diff --check` ناجحة. لم تتغير migrations أو قاعدة الإنتاج.

توثيق Laravel الرسمي يطلب PHP 8.3+، وترقية Tinker/Pest بالتوافق مع 13.x؛ PHP CLI على Hostinger سبق التحقق منه بالإصدار 8.3.37. لا يزال يلزم تأكيد إصدار PHP الخاص بموقع الويب وامتداداته من إعداد hPanel/بيئة الموقع الفعلية قبل النشر. [Laravel 13 deployment requirements](https://laravel.com/php/docs/13.x/deployment) و[Laravel 13 upgrade guide](https://laravel.com/php/docs/upgrade).

بعد اعتماد هذا التحديث المحلي تُعاد محاولة أداة تجهيز الحزمة نفسها. حتى عند نجاحها، يظل النشر محجوبًا إلى أن يجتاز أرشيف قاعدة البيانات اختبار استعادة فعليًا إلى بيئة معزولة وتُراجع النسخ الدورية في hPanel. لا نشر أو رفع أو تعديل إنتاجي في هذه الجولة.

## الحالة النهائية لمرشح R3 المحلي — 10 ديسمبر 2026

نجحت ترقية Laravel 13 محليًا، وأُنشئ مرشح نظيف من commit المصدر e6acfa368e66680c6627cc6517b64e69ddb5e9c1:

- المسار: output/release-candidate/hafez-hostinger-post-launch-r3.
- SOURCE-REVISION.txt يثبت commit أعلاه وأن شجرة المصدر كانت نظيفة وقت البناء.
- SHA256SUMS.txt: 7,061 إدخالًا، وكل البصمات تحققت؛ بصمة ملف الـManifest نفسه 35cae1a2008ac9f208029bdfb45db2c3d9a9f572f7bcbbcdcc7cf91146ffe6da.
- Composer manifests في المرشح مطابقة للمصدر؛ الحزمة تحتوي 43 migration وملفات public/brand وpublic/fonts وpublic/build واعتماديات الإنتاج. فحص الاستبعاد النسبي أكد صفر ملفات حساسة أو قواعد بيانات محلية أو اختبارات أو ملفات شهادات PDF تاريخية. بقي storage/app/private/.gitignore كملف هيكلي فقط.
- تشغيل المرشح: php artisan --version أعاد Laravel 13.46.0؛ php artisan route:list --path=knowledge أظهر مساري مركز المعرفة؛ php artisan about --only=environment أكد Production وDebug Mode OFF. لم تُستخدم قاعدة الإنتاج.

بعد الترقية: php artisan test --compact = 334 ناجحًا / 2,213 assertion / صفر فشل أو تخطٍ؛ npm run build ناجح؛ Composer audit الكامل و--no-dev بلا تنبيهات، وvalidate/platform ناجحان؛ npm audit الكامل و--omit=dev بلا ثغرات؛ Pint للملف المعدل وgit diff --check ناجحان. الاختبار استخدم Mailpit محليًا على loopback فقط، ثم أُوقف.

**قرار النشر:** المرشح جاهز للفحص المحلي لكنه غير معتمد للنشر. نسخة الرجوع على الخادم سليمة بصماتيًا، لكن لم يحدث استرجاع فعلي إلى قاعدة معزولة؛ كما لم يُثبت إصدار PHP الخاص بويب الموقع وامتداداته من إعداد الموقع الفعلي، ولم تُراجع النسخ الدورية في hPanel. لا رفع ولا تعديل للإنتاج. يلزم توفير قاعدة/بيئة استعادة معزولة واختبار استرجاع موثق، ثم تأكيد PHP web runtime والامتدادات والنسخ الدورية قبل أي قرار نشر.


### تصحيح مرشح الإصدار النهائي بعد توثيق الحالة

أُعيد بناء المرشح بعد إقفال التقارير من HEAD النظيفة 45222d81790fc876e8d2dac662851045d0a3159c. المرجع النهائي هو output/release-candidate/hafez-hostinger-post-launch-r3-final-20261210، لا اسم المرشح المؤقت السابق. SOURCE-REVISION يثبت الشجرة النظيفة؛ الحزمة 7,061 ملف payload، وSHA-256 للـSHA256SUMS.txt هو 00b367b01f5eae3c9583819a82def15bb5b148239408aeade9518cf250bef1b5. أداة التجهيز أعادت تثبيت production dependencies وفحص المنصة وComposer Audit وخلصت بنجاح. المرشح السابق محفوظ ولم يُستبدل، وR2 محفوظ.

## مصفوفة الحالة النهائية الموحّدة — مراجعة 10 ديسمبر 2026

هذا الجدول هو الحالة الحالية المعتمدة، ويحل محل حالات BLOCKED الأقدم التي سبقت ترقية Laravel وإنتاج R3.

| البند | الحالة الحالية | الدليل |
|---|---|---|
| إصلاحات R3 المحلية | COMPLETED | حفظ GA4 المحدود، اختبارات sign_up، إصلاح الهيدر، IndexNow الاختياري، وترقيات الاعتماديات موجودة في المصدر المحلي. ملفات GA4 المنشورة سابقًا: controller وBlade مطابقان بالـSHA-256 للمصدر؛ ملف routes على الإنتاج يحوي مسار analytics نفسه، والنسخة المحلية تضيف مسار IndexNow فقط. |
| الاختبارات والبناء والتدقيق | VERIFIED | 334 اختبارًا / 2,213 assertion / صفر فشل أو تخطٍ؛ Vite build وComposer audit الكامل و--no-dev وvalidate/platform وnpm audits وPint المعدل وdiff-check ناجحة. |
| المرشح المحلي | VERIFIED | output/release-candidate/hafez-hostinger-post-launch-r3-final-20261210؛ source commit وقت البناء 45222d81790fc876e8d2dac662851045d0a3159c؛ الشجرة نظيفة؛ 7,061 ملف payload؛ SHA256SUMS.txt SHA-256 = 00b367b01f5eae3c9583819a82def15bb5b148239408aeade9518cf250bef1b5. Commit e338406073c47f3cd02f79863c444ecc261dc69d أضاف توثيقًا فقط بعد بناء المرشح، ولم يغير ملفات التشغيل. |
| محتوى الحزمة | VERIFIED | 43 migration، build/fonts/brand، واعتماديات الإنتاج موجودة؛ لا ملف env حقيقي أو DB محلية أو ملفات اختبارات أو PDF تاريخية أو ملفات QA. لا اختلاف migrations عن R2. |
| PHP وامتداداته على Hostinger | VERIFIED | إعداد الموقع في hPanel يعرض PHP 8.3. امتدادات Composer المطلوبة مفعلة، ومنها DOM وfileinfo وmbstring وPDO وnd_pdo_mysql؛ لم يتغير الإعداد. |
| النسخة الاحتياطية | PARTIAL / BLOCKED للنشر | توجد نسخة يدوية خاصة خارج webroot وفحوص ضغط وبصمات سليمة كما سبق توثيقها. hPanel يعرض تكرارًا أسبوعيًا، لكن Restore & Download يعرض عدم توفر نسخة بعد، وأول نسخة متوقعة في 2026-12-10. لم يُجر استرجاع فعلي معزول؛ لا يمكن ادعاء قابلية الاستعادة. |
| حالة الإنتاج | VERIFIED: R2 مستمر | public_html/index.php يشير إلى hafez-release-stage-20261210-r2/payload؛ سجل الإصدار 708a2af40b91baf878deab4ac346782897267c45؛ Artisan على المضيف يبين Laravel 12.75.0. لم يُرفع R3 ولم تتغير قاعدة أو ملفات الإنتاج. |
| الروابط العامة | VERIFIED | root و/knowledge وصفحة مقال فعلية وsitemap.xml وrobots.txt = 200. HTTP إلى HTTPS يحافظ على المسار والاستعلام. تحقق TLS ناجح للأصل وwww (curl verify result 0). https://www لا يزال يعرض على www بلا تحويل إلى الأصل؛ لا تغيير DNS/SSL/redirect ضمن هذا العمل. |
| تكاملات البحث والتحليلات | VERIFIED من الدليل السابق، دون إعادة إعداد | GSC وBing: Sitemap مقبولة و18 رابطًا مكتشفًا وفق آخر نتيجة موثقة. GA4: page_view حي بعد الموافقة مثبت؛ sign_up الإنتاجي غير مثبت ولا تُرسل أحداث اصطناعية. |
| IndexNow | VERIFIED محليًا، غير منشور وغير مفعل | الاختبارات تستخدم HTTP fake محليًا وتغطي النشر/تغيير slug/إلغاء النشر/فشل الخدمة وعدم التكرار. مفتاح الإنتاج غائب/غير صالح، لذلك لا يمكن إرسال إشعار. لم يُرسل أي طلب خارجي. |
| هيدر الموبايل | VERIFIED محليًا | صور Playwright عند 360 و390 و1440 وفتح القائمة محفوظة في output/playwright/hafez-r3-header-review-20261210/. لا ادعاء بأن الهيدر المحدّث منشور على الإنتاج. |
| تطبيقات المراجعة المحلية | VERIFIED | GET إلى 127.0.0.1:8000/ و127.0.0.1:8023/knowledge أعاد 200. |

### قرار الإطلاق

R3 **مكتمل محليًا وجاهز كمرشح فقط**؛ الإنتاج **غير جاهز للتحديث بعد** لأن نقطة استعادة DB لا تظهر في hPanel ولا يوجد اختبار restore معزول. لا نرفع المرشح الآن. الإجراء التالي الآمن: انتظار ظهور النسخة الأسبوعية في hPanel، ثم اختبار استعادتها في قاعدة/بيئة منفصلة لا تمس قاعدة الموقع، وتوثيق الاسترجاع؛ وبعدها إعادة تقييم نشر R3. لا حاجة لتغيير DNS أو إعدادات SSL ضمن R3.