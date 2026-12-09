# دليل نشر Hafez System على Hostinger Shared Hosting

هذا دليل إعداد محلي فقط. لم يتم الاتصال بحساب Hostinger أو تغيير DNS أو رفع أي ملف. الدومين الذي اعتمده المالك هو `https://hafez-system.com/`؛ يجب التحقق من الخطة والاستضافة وإعدادات DNS/TLS الفعلية قبل أي نشر.

## متطلبات الحساب التي يجب تأكيدها

1. في hPanel افتح **Websites → Manage site → PHP Configuration**، واختر PHP 8.3 أو أحدث متاح ومتوافق. حزمة المشروع تتطلب PHP `^8.2`؛ وثّق الإصدار الفعلي من **PHP Info** للموقع ومن CLI منفصلًا قبل التشغيل. غيّر extensions والحدود من PHP Configuration، ثم افحص القيم الفعلية في PHP Info. يلزم `pdo_mysql` وامتدادات Composer المسجلة بالحزمة؛ المرجع الحاسم هو `composer check-platform-reqs --no-dev` على نسخة المرشح وبـPHP الموقع. Hostinger يشرح مكان ضبط الإصدار والإضافات [هنا](https://www.hostinger.com/support/1575755-how-to-change-the-php-version-of-your-hosting-plan/) و[هنا](https://www.hostinger.com/support/4667515-how-to-manage-php-extensions-and-options-in-hostinger/) وطريقة قراءة الإعدادات [هنا](https://www.hostinger.com/support/1583467-how-to-check-the-php-information-of-your-website-in-hostinger/).
2. من **Websites → Manage site → Databases** أنشئ قاعدة إنتاج فارغة ومستخدمها، ثم اقرأ Host/Port/Database/User من بطاقة Connection. لا تستخدم بيانات قاعدة التطوير. Hostinger يوفر ذلك في [دليل إنشاء MySQL](https://www.hostinger.com/support/1583542-how-to-create-a-new-mysql-database-in-hostinger/) و[تفاصيل الاتصال](https://www.hostinger.com/support/1583552-how-to-find-your-mysql-database-details-in-hostinger/). بيئة Web/Cloud لدى Hostinger تستخدم MariaDB، وتدعم InnoDB وفق [مرجع قواعد البيانات الرسمي](https://www.hostinger.com/support/which-databases-and-data-tools-are-supported-at-hostinger/). سجل إصدار MariaDB الفعلي من phpMyAdmin قبل اعتماد المرشح.
3. من **Advanced → PHP Configuration → PHP Info** اقرأ `memory_limit`, `max_execution_time`, `upload_max_filesize`, `post_max_size`, والامتدادات. لا تفترض سقفًا موحدًا لكل الخطط؛ حدود الخطة نفسها هي المرجع.
4. تحقق من document root للدومين. الأفضل توجيه الويب إلى مجلد `public` للمرشح مع إبقاء بقية Laravel خارجه. إذا كانت الخطة تفرض جذرًا ثابتًا، استخدم جذر الحزمة وملف `.htaccess` المرفق فقط بعد اختبار قواعد rewrite والحظر للمجلدات الحساسة على الخطة. لا تنسخ `.env` أو `storage/app/private` إلى جذر عام قابل للتصفح.
5. اختبار `/storage/knowledge-preview/covers/...` مطلوب بعد إنشاء `public/storage`. Symlink معطل افتراضيًا في خطط Web/Cloud حتى تمكين الوظيفة اللازمة، ووكالة Agency لا تدعمه حسب [دليل symlink](https://www.hostinger.com/support/1583694-how-to-create-a-symlink-at-hostinger/). لا تعتمد النشر قبل نجاح التخزين العام الخاص بالأغلفة والتأكد أن تخزين الشهادات يبقى خاصًا.
6. تحقق من وجود `mod_rewrite` وقراءة `.htaccess`. توضح Hostinger أن mod_rewrite متاح في Web/Cloud ضمن [خيارات النقل والخادم](https://www.hostinger.com/support/which-file-transfer-and-server-access-options-are-supported-at-hostinger/). اختبر مسارات الحظر والإعادة على الموقع الفعلي قبل فتحه.
7. SSH/Composer يتوقفان على الخطة. Hostinger يذكر أن Composer 2 متاح على خطط محددة، وأن PHP CLI قد يختلف عن PHP الموقع؛ راجع [استخدام Composer](https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger/) و[مشاكل Composer وإصدار PHP](https://www.hostinger.com/support/5792082-how-to-solve-common-composer-issues-at-hostinger/). المرشح يتضمن تبعيات Composer الإنتاجية محليًا فلا يلزم تشغيل Composer في الخادم إذا اجتازت التبعيات فحص المنصة.
8. يلزم SMTP معروف ومصرح به من المالك لاختبار OTP بعد النشر. إعداد SMTP أو استقبال الرسائل الفعلي لم يُختبر على حساب Hostinger. Queue مضبوط في المثال على `sync` كي لا تتراكم رسائل `ShouldQueue` دون عامل تشغيل دائم؛ هذا يجعل تسليم البريد جزءًا من طلب الويب، ويجب قياس زمنه عبر SMTP المضيف.

## النسخ الاحتياطي المطلوب قبل النشر

حتى لو كانت الخطة هي إطلاق نظيف، خذ نسخة متسقة قبل أول تغيير من: ملفات التطبيق الحالية، ملف `.env` خارج جذر الويب، قاعدة البيانات، الملفات المرفوعة، كل مجلدات التخزين العام والخاص، شهادات PDF التاريخية، ملفات الإعداد، الأصول الأمامية الحالية وملفات اللوجو والخطوط. خزّن نسخة قاعدة SQL والملفات في مكان منفصل عن مساحة الموقع، وسجل SHA-256 للملفات والأرشيف. اختبر الاستعادة في قاعدة ومجلد منفصلين. لا تستبدل `.env` أو قاعدة موجودة أو uploads أو PDFs أو assets في مكانها.

## ترتيب النشر المقترح بعد اعتماد الاستضافة

1. أكد الخطة، الدومين، HTTPS، PHP CLI والويب، extensions، MariaDB/InnoDB، document root، rewrite، symlink، SMTP، الحصص والصلاحيات.
2. خذ النسخة الاحتياطية واختبر استعادتها كما سبق.
3. ارفع الحزمة إلى مجلد إصدار جديد غير مرتبط بالموقع، ثم افحص `SHA256SUMS.txt` قبل ربطه بالدومين.
4. أنشئ ملف `.env` جديدًا من `.env.example` داخل موضع غير عام إن أمكن؛ لا ترفع أسرارًا للمحادثة أو Git. ضع APP_KEY وقاعدة البيانات وSMTP وأبق `APP_DEBUG=false`, `SEO_INDEXING_ENABLED=false`.
5. اضبط الصلاحيات المطلوبة للكتابة في `storage` و`bootstrap/cache` فقط. أنشئ `public/storage` بعد التأكد من symlink. تحقّق أن الملفات الخاصة لا تُعرض من `/storage/app/private` أو `/storage/certificates`.
6. نفذ `php artisan optimize:clear` ثم `php artisan migrate --force` على قاعدة الإنتاج الفارغة الجديدة فقط، وراجع قائمة الترحيلات قبل التنفيذ. لا تستخدم `migrate:fresh` ولا تستورد قاعدة التطوير.
7. أنشئ حساب Platform Admin من القيم التي يدخلها المالك في البيئة باستخدام `php artisan db:seed --class=AdminUserSeeder --force`. الأمر ينشئ الحساب عند غيابه ولا يغير أي حساب قائم. أزل متغيرات الإنشاء المؤقتة بعد نجاح الدخول، ثم أعد بناء config cache.
8. استورد المقالات المعتمدة بمراجعة المالك فقط عبر `php artisan db:seed --class=ImportApprovedKnowledgeArticlesSeeder --force`. ينشئ الملف عشر مقالات كمسودات فقط؛ لا ينشرها. راجع الصور ثم اطلب موافقة نشر منفصلة.
9. نفذ `php artisan storage:link`, `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache` إذا اجتازت أوامرها بيئة المضيف. لا تشغل worker دائمًا على shared hosting؛ القيم الحالية تستخدم Queue `sync`.
10. نفذ فحوص `/`, `/knowledge`, `/robots.txt`, `/sitemap.xml`, صفحة 404، الدخول ولوحة الإدارة، البريد التجريبي المصرح، صور الأغلفة، وتأكد من عدم تسرب `.env` أو مجلدات Laravel. لا تفعّل الفهرسة قبل موافقة المالك.
11. بعد تأكيد أن TLS يعمل على `https://hafez-system.com/`, يوافق المالك على `SEO_INDEXING_ENABLED=true` وcanonical. ثم يمكنه وحده إضافة Search Console ورفع sitemap؛ لا يرسل هذا الإجراء أي شيء آليًا لمحركات البحث.

## الاستعادة

افصل الدومين/جذر الويب عن مجلد الإصدار الجديد أولًا. أعد ربط مجلد الإصدار السابق، وأعد `.env` وملفات الأصول والرفع من النسخة المعتمدة. استعد قاعدة الإنتاج إلى قاعدة جديدة منفصلة للتحقق قبل استعادتها إلى القاعدة الحالية. لا تمسح الجداول على قاعدة الإنتاج. إذا كان الإصدار الجديد قد استقبل سجلات حقيقية، أوقف الكتابة وخذ نسخة إضافية قبل أي استعادة؛ قد تؤدي استعادة النسخة القديمة إلى فقد تغييرات ما بعد النشر، لذا يلزم قرار مالك قبل ذلك.

## حدود التأكيد

هذا الدليل يستند إلى توثيق Hostinger الرسمي المذكور ويثبت تحضير الملفات محليًا فقط. لا يثبت خطة المالك أو مسارات حسابه أو حدود الموارد أو نجاح SMTP أو symlink أو .htaccess أو قاعدة البيانات على حسابه. يلزم تحقق hPanel قبل اعتماد الإنتاج.
