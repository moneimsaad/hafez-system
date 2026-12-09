<x-app-layout>
    <x-slot name="header">
        <div>
            <nav class="small text-muted mb-2" aria-label="مسار التنقل">
                <a href="{{ route('dashboard') }}">لوحة التحكم</a> / <a href="{{ route('competitions.index') }}">مسابقاتي</a> / <a href="{{ route('competitions.show', $competition) }}">{{ $competition->title }}</a> / إضافة مستويات للمسابقة
            </nav>
            <p class="small text-success fw-bold mb-1">إعداد المسابقة</p>
            <h1 class="h3 mb-1">إضافة مستويات للمسابقة</h1>
            <p class="text-muted mb-0">اختر مستوى واحداً أو أكثر من مستويات حسابك لإضافته إلى <strong>{{ $competition->title }}</strong>.</p>
        </div>
    </x-slot>

    <div class="container-fluid py-4 px-3 px-lg-4">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                <x-ui.alert />
                <form method="POST" action="{{ route('competitions.levels.attach', $competition) }}" class="card hafez-card border-0" novalidate data-hafez-submit>
                    @csrf
                    <div class="card-body p-3 p-md-4 p-lg-5">
                        <x-ui.validation-errors />
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                            <p class="small text-muted mb-0">تظهر المستويات الافتراضية والمستويات التي أنشأتها سابقاً. المستوى المرتبط بالفعل موضح ولا يمكن اختياره مرة أخرى.</p>
                            <span class="badge rounded-pill text-bg-light border align-self-start align-self-sm-center" id="selected-level-count" aria-live="polite">المحدد: 0</span>
                        </div>

                        @if($levels->isNotEmpty())
                            @if($availableLevelCount === 0)
                                <div class="hafez-empty-state text-center py-3 mb-3">
                                    <div class="hafez-empty-icon" aria-hidden="true">⌁</div>
                                    <p class="fw-semibold mb-1">لا توجد مستويات جديدة للربط.</p>
                                    <p class="small text-muted mb-0">كل المستويات المتاحة لحسابك مرتبطة بالفعل بهذه المسابقة.</p>
                                </div>
                            @endif
                            <div class="mb-4">
                                <label class="form-label" for="level-search">البحث عن مستوى</label>
                                <input id="level-search" type="search" class="form-control" placeholder="اكتب اسم المستوى أو مقدار الحفظ" autocomplete="off">
                            </div>

                            <div class="row g-3" id="available-levels">
                                @foreach(['system' => 'مستويات المنصة', 'organizer' => 'مستوياتي'] as $type => $heading)
                                    @if(($levels[$type] ?? collect())->isNotEmpty())
                                        <section class="col-12" data-level-group="{{ $type }}" aria-labelledby="level-group-{{ $type }}">
                                            <h2 class="h6 text-success border-bottom pb-2 mb-3" id="level-group-{{ $type }}">{{ $heading }}</h2>
                                            <div class="row g-3">
                                                @foreach($levels[$type] as $level)
                                                    @php($alreadyLinked = in_array((int) $level->id, $assignedLevelIds, true))
                                                    <div class="col-12 col-md-6 level-option" data-level-search="{{ mb_strtolower($level->name.' '.$level->memorization_amount.' '.$level->description) }}">
                                                        <label class="card h-100 border level-choice p-3 {{ $alreadyLinked ? 'bg-light' : 'cursor-pointer' }}">
                                                            <span class="d-flex gap-3 align-items-start">
                                                                <input class="form-check-input mt-1 level-checkbox" type="checkbox" name="competition_level_ids[]" value="{{ $level->id }}" data-min-age="{{ $level->default_min_age }}" data-max-age="{{ $level->default_max_age }}" data-total-score="{{ $level->default_total_score }}" data-passing-score="{{ $level->default_passing_score }}" @disabled($alreadyLinked) @checked(!$alreadyLinked && in_array((string) $level->id, (array) old('competition_level_ids', []), true))>
                                                                <span class="flex-grow-1">
                                                                    <strong class="d-block">{{ $level->name }}</strong>
                                                                    <span class="small text-muted d-block">مقدار الحفظ: {{ $level->memorization_amount }}</span>
                                                                    @if($level->description)<span class="small text-muted d-block mt-1">{{ $level->description }}</span>@endif
                                                                    @if($level->default_min_age !== null && $level->default_max_age !== null)
                                                                        <span class="small text-muted d-block mt-2">العمر: {{ $level->default_min_age }}–{{ $level->default_max_age }} سنة</span>
                                                                    @endif
                                                                    @if($level->default_total_score !== null && $level->default_passing_score !== null)
                                                                        <span class="small text-muted d-block">الدرجة الكلية: {{ number_format((float) $level->default_total_score, 2) }} · النجاح: {{ number_format((float) $level->default_passing_score, 2) }}</span>
                                                                    @endif
                                                                    <span class="badge text-bg-light border mt-2">{{ $type === 'system' ? 'مستوى منصة' : 'مستوى خاص بي' }}</span>
                                                                    @if($alreadyLinked)<span class="badge text-bg-success mt-2">مرتبط بالفعل</span>@endif
                                                                </span>
                                                            </span>
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </section>
                                    @endif
                                @endforeach
                            </div>
                            <p id="no-search-results" class="alert alert-light border mt-3 d-none">لا توجد مستويات مطابقة للبحث.</p>
                        @else
                            <div class="hafez-empty-state text-center py-4">
                                <div class="hafez-empty-icon" aria-hidden="true">⌁</div>
                                <p class="fw-semibold mb-2">لا توجد مستويات متاحة للربط الآن.</p>
                                <p class="small text-muted mb-0">أنشئ مستوى جديداً وسيُضاف إلى حسابك ويرتبط بهذه المسابقة.</p>
                            </div>
                        @endif

                        <div class="alert alert-light border small mt-4 mb-0">
                            لا تتغير بيانات المستوى عند ربطه. إذا لم يكن للمستوى إعدادات افتراضية، تُستخدم للمسابقة قيم العمر 0–120 والدرجة 100 ودرجة النجاح 60.
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-0 px-3 px-md-4 pb-4 d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2">
                        <a href="{{ route('competitions.show', $competition) }}" class="btn btn-outline-secondary">العودة إلى تفاصيل المسابقة</a>
                        @if($availableLevelCount > 0)
                            <button class="btn btn-success" id="attach-selected-levels" type="submit" disabled>ربط المستويات المحددة</button>
                        @endif
                    </div>
                </form>

                <section class="card hafez-card border-0 mt-4" aria-labelledby="create-level-title">
                    <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div>
                            <h2 class="h5 mb-1" id="create-level-title">لم تجد المستوى المناسب؟</h2>
                            <p class="text-muted mb-0">يمكنك إنشاء مستوى جديد وفق شروط مسابقتك.</p>
                        </div>
                        <a href="{{ route('competition-branches.create', ['competition_id' => $competition->id]) }}" class="btn btn-outline-success text-nowrap">إنشاء مستوى جديد</a>
                    </div>
                </section>
            </div>
        </div>
    </div>

    @if($levels->isNotEmpty())
        <script>
            (() => {
                const search = document.getElementById('level-search');
                const options = [...document.querySelectorAll('.level-option')];
                const checkboxes = [...document.querySelectorAll('.level-checkbox:not(:disabled)')];
                const empty = document.getElementById('no-search-results');
                const count = document.getElementById('selected-level-count');
                const submit = document.getElementById('attach-selected-levels');

                const updateSelection = () => {
                    const selected = checkboxes.filter((checkbox) => checkbox.checked).length;
                    count.textContent = `المحدد: ${selected}`;
                    if (submit) submit.disabled = selected === 0;
                };

                search?.addEventListener('input', () => {
                    const term = search.value.trim().toLocaleLowerCase('ar');
                    let visible = 0;
                    options.forEach((option) => {
                        const matches = !term || option.dataset.levelSearch.includes(term);
                        option.classList.toggle('d-none', !matches);
                        visible += matches ? 1 : 0;
                    });
                    document.querySelectorAll('[data-level-group]').forEach((group) => {
                        group.classList.toggle('d-none', !group.querySelector('.level-option:not(.d-none)'));
                    });
                    empty.classList.toggle('d-none', visible !== 0);
                });

                checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
                updateSelection();
            })();
        </script>
    @endif
</x-app-layout>
