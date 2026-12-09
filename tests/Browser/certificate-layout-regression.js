async (page) => {
    const baseUrl = 'http://127.0.0.1:8000/certificates/verify/CERT-20261205190657-231734D8/view';
    const output = 'D:/Projects_Programming/Training/hafez-system/output/audit/certificate-visual-layout-20261209/regression';

    await page.route('**/*', (route) => {
        const url = route.request().url();
        if (url.startsWith('http://127.0.0.1:8000/') || url.startsWith('data:') || url.startsWith('blob:') || url === 'about:blank') {
            return route.continue();
        }

        return route.abort();
    });

    const cases = [
        {name: 'short', student: 'عمر خالد مصطفى', competition: 'مسابقة رسالة لحفظ القرآن', level: 'جزء عم', achievement: false},
        {name: 'participation', student: 'مريم أحمد', competition: 'مسابقة الحفظ السنوية', level: 'جزء تبارك', title: 'شهادة مشاركة', achievement: false},
        {name: 'percentage', student: 'يوسف إبراهيم', competition: 'مسابقة الحفظ والتلاوة للناشئة', level: 'خمسة أجزاء', achievement: true},
        {name: 'long-student', student: 'متسابق تجريبي ذو اسم عربي طويل لاختبار حدود الشهادة', competition: 'مسابقة الحفظ السنوية', level: 'جزء عم', achievement: true},
        {name: 'long-competition', student: 'متسابق تجريبي', competition: 'المسابقة التجريبية السنوية لحفظ القرآن الكريم ومراجعته على مستوى المحافظة', level: 'جزء عم', achievement: true},
        {name: 'long-level', student: 'متسابق تجريبي', competition: 'مسابقة الحفظ السنوية', level: 'مستوى الحفظ المتقدم: حفظ خمسة أجزاء متتابعة مع إتقان المراجعة والتلاوة', achievement: true},
    ];

    const assertGeometry = async (mode, name) => page.locator('.certificate-sheet').evaluate((sheet, args) => {
        const rect = (element) => element.getBoundingClientRect();
        const sheetRect = rect(sheet);
        const frame = getComputedStyle(sheet, '::before');
        const left = sheetRect.left + (parseFloat(frame.left) || 0) + (parseFloat(frame.borderLeftWidth) || 0);
        const right = sheetRect.right - (parseFloat(frame.right) || 0) - (parseFloat(frame.borderRightWidth) || 0);
        const top = sheetRect.top + (parseFloat(frame.top) || 0) + (parseFloat(frame.borderTopWidth) || 0);
        const bottom = sheetRect.bottom - (parseFloat(frame.bottom) || 0) - (parseFloat(frame.borderBottomWidth) || 0);
        const footer = sheet.querySelector('.certificate-sheet__meta');
        const required = [
            ['QR', footer.querySelector('.certificate-sheet__qr img')],
            ['نص التحقق', footer.querySelector('.certificate-sheet__qr small')],
            ['تذييل الدعاء', footer.querySelector('.certificate-sheet__footer-center p')],
            ['عنوان التاريخ', footer.querySelector('.certificate-sheet__footer-center small')],
            ['تاريخ الإصدار', footer.querySelector('.certificate-sheet__footer-center strong')],
            ['عنوان الرقم', footer.querySelector('.certificate-sheet__number small')],
            ['رقم الشهادة', footer.querySelector('.certificate-sheet__number strong')],
        ];
        const failures = required.flatMap(([label, element]) => {
            if (!element || element.getClientRects().length === 0) return [`${label}: missing or hidden`];
            const box = rect(element);
            return box.left < left + 7 || box.right > right - 7 || box.top < top + 7 || box.bottom > bottom - 7
                ? [`${label}: outside frame-safe area (${box.left.toFixed(1)},${box.top.toFixed(1)}–${box.right.toFixed(1)},${box.bottom.toFixed(1)})`]
                : [];
        });

        const [logo, phrase] = sheet.querySelectorAll('.certificate-sheet__brand > *');
        const headerLeftInset = rect(phrase).left - left;
        const headerRightInset = right - rect(logo).right;
        if (Math.abs(headerLeftInset - headerRightInset) > 2) {
            failures.push(`header side margins differ by ${Math.abs(headerLeftInset - headerRightInset).toFixed(1)}px`);
        }

        return {mode: args.mode, case: args.name, frame: {left, right, top, bottom}, headerLeftInset, headerRightInset, failures};
    }, {mode, name});

    const results = [];
    for (const item of cases) {
        await page.goto(baseUrl, {waitUntil: 'networkidle'});
        await page.evaluate(async (data) => {
            await document.fonts.ready;
            await Promise.all([...document.images].map((image) => image.decode().catch(() => {})));
            const sheet = document.querySelector('.certificate-sheet');
            sheet.querySelector('.certificate-sheet__student').textContent = data.student;
            sheet.querySelector('.certificate-sheet__competition').textContent = data.competition;
            sheet.querySelector('.certificate-sheet__level').textContent = data.level;
            if (data.title) sheet.querySelector('.certificate-sheet h2').textContent = data.title;
            sheet.querySelector('.certificate-sheet__achievement').style.display = data.achievement ? '' : 'none';
            window.dispatchEvent(new Event('resize'));
            await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
        }, item);

        const screenResult = await assertGeometry('screen', item.name);
        if (screenResult.failures.length) throw new Error(JSON.stringify(screenResult));
        const [download] = await Promise.all([
            page.waitForEvent('download'),
            page.locator('[data-certificate-export]').click(),
        ]);
        await download.saveAs(`${output}/${item.name}-download.pdf`);

        await page.emulateMedia({media: 'print'});
        await page.evaluate(() => window.dispatchEvent(new Event('beforeprint')));
        const printResult = await assertGeometry('print', item.name);
        if (printResult.failures.length) throw new Error(JSON.stringify(printResult));
        await page.pdf({path: `${output}/${item.name}-print.pdf`, format: 'A4', landscape: true, printBackground: true, preferCSSPageSize: true});
        await page.emulateMedia({media: 'screen'});
        await page.evaluate(() => window.dispatchEvent(new Event('afterprint')));
        results.push(screenResult, printResult);
    }

    return {cases: cases.length, geometryChecks: results.length, failedChecks: 0, results};
}
