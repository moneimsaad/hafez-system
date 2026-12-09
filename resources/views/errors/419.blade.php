@php
    $referer = request()->headers->get('referer');
    $refererParts = is_string($referer) ? parse_url($referer) : false;
    $refererPort = is_array($refererParts) ? ($refererParts['port'] ?? (($refererParts['scheme'] ?? '') === 'https' ? 443 : 80)) : null;
    $requestPort = request()->getPort();
    $sameOrigin = is_array($refererParts)
        && in_array(strtolower((string) ($refererParts['scheme'] ?? '')), ['http', 'https'], true)
        && strtolower((string) ($refererParts['host'] ?? '')) === strtolower(request()->getHost())
        && $refererPort === $requestPort
        && ! isset($refererParts['user'], $refererParts['pass']);
    $previousPath = $sameOrigin ? ($refererParts['path'] ?? '/') : '/';
    $previousUrl = str_starts_with($previousPath, '/') ? $previousPath : '/';
    if ($sameOrigin && ! empty($refererParts['query'])) {
        $previousUrl .= '?'.$refererParts['query'];
    }
@endphp
@include('errors.layout', [
    'code' => '419',
    'title' => 'انتهت الجلسة',
    'description' => 'لم يُنفذ الطلب لأن صلاحية الجلسة انتهت. سجّل الدخول، ثم ارجع إلى الصفحة وأعد الإجراء يدويًا؛ لن نعيد إرسال أي تغيير تلقائيًا.',
    'actions' => [
        ['label' => 'تسجيل الدخول', 'href' => route('login'), 'class' => 'btn-success'],
        ['label' => 'العودة إلى الصفحة السابقة', 'href' => $previousUrl, 'class' => 'btn-outline-secondary'],
    ],
])
