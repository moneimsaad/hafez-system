<?php

use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;

test('shared confirmation dialog is branded accessible and provides clear keyboard actions', function () {
    $html = view('components.ui.confirmation-dialog')->render();

    expect($html)->toContain('<dialog')
        ->and($html)->toContain('aria-labelledby="hafez-confirm-title"')
        ->and($html)->toContain('aria-describedby="hafez-confirm-message"')
        ->and($html)->toContain('data-hafez-confirm-cancel')
        ->and($html)->toContain('data-hafez-confirm-accept')
        ->and($html)->toContain('إلغاء')
        ->and($html)->toContain('تأكيد');
});

test('date inputs explain the local date and time format and allow typing', function () {
    $errors = new ViewErrorBag;
    $date = view('components.ui.date-input', ['name' => 'registration_start_date', 'type' => 'datetime'])->with('errors', $errors)->render();
    $day = view('components.ui.date-input', ['name' => 'birth_date', 'type' => 'date'])->with('errors', $errors)->render();

    expect($date)->toContain('inputmode="text"')
        ->and($date)->toContain('autocomplete="off"')
        ->and($date)->toContain('اليوم/الشهر/السنة ثم الوقت بنظام 24 ساعة')
        ->and($date)->toContain('registration_start_date-date-help')
        ->and($day)->toContain('اكتب اليوم/الشهر/السنة');
});

test('session expiry page only offers login or a same-origin GET return and never retries the action', function () {
    $request = Request::create('http://127.0.0.1:8000/errors/419', 'GET', [], [], [], [
        'HTTP_REFERER' => 'http://127.0.0.1:8000/competitions/12/edit?tab=dates',
    ]);
    app()->instance('request', $request);
    $html = view('errors.419')->render();

    expect($html)->toContain('لن نعيد إرسال أي تغيير تلقائيًا')
        ->and($html)->toContain('/competitions/12/edit?tab=dates')
        ->and($html)->toContain('تسجيل الدخول')
        ->and($html)->not->toContain('<form');
});

test('session expiry page rejects cross-origin referers', function () {
    $request = Request::create('http://127.0.0.1:8000/errors/419', 'GET', [], [], [], [
        'HTTP_REFERER' => 'https://example.com/steal',
    ]);
    app()->instance('request', $request);
    $html = view('errors.419')->render();

    expect($html)->not->toContain('https://example.com/steal');
});
