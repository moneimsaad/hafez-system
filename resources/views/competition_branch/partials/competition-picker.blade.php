<div class="mb-3">
    <label class="form-label" for="competition-picker-search">ابحث داخل المسابقات</label>
    <input id="competition-picker-search" type="search" class="form-control" autocomplete="off" placeholder="اكتب اسم المسابقة">
</div>
<div class="row g-2" id="competition-picker-options">
    @forelse($competitions as $competition)
        <div class="col-12 col-md-6" data-competition-option data-competition-name="{{ mb_strtolower($competition->title) }}">
            <label class="form-check border rounded-3 p-3 pe-5 h-100">
                <input class="form-check-input" type="checkbox" name="competition_ids[]" value="{{ $competition->id }}" @checked(in_array($competition->id, old('competition_ids', $selectedCompetitionIds), false))>
                <span class="form-check-label">{{ $competition->title }}
                    @if(isset($currentCompetition) && $currentCompetition && $competition->id === $currentCompetition->id)
                        <span class="badge text-bg-success">المسابقة الحالية</span>
                    @endif
                </span>
            </label>
        </div>
    @empty
        <div class="col-12"><p class="text-muted small mb-0">لا توجد مسابقات متاحة لربطها.</p></div>
    @endforelse
</div>
<p id="competition-picker-empty" class="text-muted small mt-2 mb-0" hidden>لا توجد مسابقات مطابقة للبحث.</p>
@error('competition_ids')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
<script>
    (() => {
        const search = document.getElementById('competition-picker-search');
        const options = [...document.querySelectorAll('[data-competition-option]')];
        const empty = document.getElementById('competition-picker-empty');

        search?.addEventListener('input', () => {
            const term = search.value.trim().toLocaleLowerCase('ar');
            let visible = 0;

            options.forEach((option) => {
                const matches = !term || option.dataset.competitionName.includes(term);
                option.classList.toggle('d-none', !matches);
                visible += matches ? 1 : 0;
            });

            if (empty) empty.hidden = visible !== 0;
        });
    })();
</script>
