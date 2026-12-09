<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompetitionBranchRequest;
use App\Http\Requests\UpdateCompetitionBranchRequest;
use App\Models\Competition;
use App\Models\CompetitionBranch;
use App\Models\CompetitionLevel;
use App\Models\CompetitionLevelAssignment;
use App\Services\AuditLogService;
use App\Services\CompetitionLevelAssignmentSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CompetitionBranchController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', CompetitionBranch::class);
        $archived = request()->boolean('archived');
        $query = CompetitionLevel::query()
            ->where('type', 'organizer')
            ->where('created_by', auth()->id())
            ->where('status', $archived ? 'archived' : 'active')
            ->withCount('assignments');
        if ($search = request('search')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        }
        $levels = $query->latest()->paginate(15)->withQueryString();

        return view('competition_branch.index', compact('levels', 'archived'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', CompetitionBranch::class);

        $currentCompetition = null;
        if ($request->filled('competition_id')) {
            $currentCompetition = Competition::query()
                ->when(auth()->user()->role !== 'Platform Admin', fn ($query) => $query->where('created_by', auth()->id()))
                ->find($request->integer('competition_id'));
        }

        $competitions = Competition::query()
            ->when(auth()->user()->role !== 'Platform Admin', fn ($query) => $query->where('created_by', auth()->id()))
            ->orderBy('title')
            ->get();
        $selectedCompetitionIds = $currentCompetition ? [$currentCompetition->id] : [];

        return view('competition_branch.create', compact('currentCompetition', 'competitions', 'selectedCompetitionIds'));
    }

    public function store(Request $request, AuditLogService $audit, CompetitionLevelAssignmentSyncService $sync)
    {
        Gate::authorize('create', CompetitionBranch::class);
        if ($request->boolean('reusable_level')) {
            $data = $this->validateReusableLevel($request);
            $selectedCompetitionIds = $this->validatedOrganizerCompetitionIds($request);
            $currentCompetitionId = $request->filled('current_competition_id')
                ? (int) $request->input('current_competition_id')
                : null;

            if ($currentCompetitionId && ! in_array($currentCompetitionId, $selectedCompetitionIds, true)) {
                throw ValidationException::withMessages(['competition_ids' => 'يجب ربط المستوى بالمسابقة التي بدأت منها عملية الإنشاء.']);
            }

            if ($selectedCompetitionIds !== [] && collect(['default_min_age', 'default_max_age', 'default_total_score', 'default_passing_score'])->contains(fn (string $key) => ! array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '')) {
                throw ValidationException::withMessages(['default_total_score' => 'أكمل الأعمار والدرجات الافتراضية قبل ربط المستوى بالمسابقات.']);
            }

            $level = DB::transaction(function () use ($data, $request, $selectedCompetitionIds, $sync): CompetitionLevel {
                $level = CompetitionLevel::create([...$data, 'created_by' => $request->user()->id, 'type' => 'organizer', 'status' => 'active']);

                foreach ($selectedCompetitionIds as $competitionId) {
                    $sync->createBranch([
                        'competition_id' => $competitionId,
                        'min_age' => $data['default_min_age'],
                        'max_age' => $data['default_max_age'],
                        'total_score' => $data['default_total_score'],
                        'passing_score' => $data['default_passing_score'],
                    ], $level);
                }

                return $level;
            });
            $audit->record($request->user()->id, 'created', $level, null, null, $level->only(['name', 'type']));

            if ($currentCompetitionId) {
                return redirect()->route('competitions.show', $currentCompetitionId)->with('status', 'تم إنشاء المستوى وربطه بالمسابقات المحددة.');
            }

            return redirect()->route('competition-branches.index')->with('status', 'تم إنشاء المستوى بنجاح.');
        }
        $data = app(StoreCompetitionBranchRequest::class)->validated();
        $branch = $sync->createFromData($data);
        $audit->record($request->user()->id, 'created', $branch, null, null, $branch->only(['competition_id', 'name']));

        return redirect()->route('competition-branches.show', $branch)->with('status', 'تمت إضافة مستوى المسابقة بنجاح.');
    }

    public function createExistingLevel(Competition $competition)
    {
        Gate::authorize('update', $competition);

        $assignedLevelIds = CompetitionLevelAssignment::query()
            ->where('competition_id', $competition->id)
            ->pluck('competition_level_id');
        $ownedDefaults = CompetitionLevel::query()->where('type', 'organizer')->where('created_by', auth()->id())->pluck('name');
        $levels = CompetitionLevel::query()
            ->where('status', 'active')
            ->where(fn ($query) => $query->where(fn ($system) => $system->where('type', 'system')->whereNotIn('name', $ownedDefaults))
                ->orWhere(fn ($owned) => $owned->where('type', 'organizer')->where('created_by', auth()->id())))
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->groupBy('type');

        $assignedLevelIds = $assignedLevelIds->map(fn ($id) => (int) $id)->all();
        $availableLevelCount = $levels->flatten()->reject(fn (CompetitionLevel $level) => in_array((int) $level->id, $assignedLevelIds, true))->count();

        return view('competition_branch.add-existing', compact('competition', 'levels', 'assignedLevelIds', 'availableLevelCount'));
    }

    public function storeExistingLevels(Request $request, Competition $competition, AuditLogService $audit, CompetitionLevelAssignmentSyncService $sync)
    {
        Gate::authorize('update', $competition);

        $validated = Validator::make($request->all(), [
            'competition_level_ids' => ['required', 'array', 'min:1'],
            'competition_level_ids.*' => ['required', 'integer', 'distinct', 'exists:competition_levels,id'],
        ], [
            'competition_level_ids.required' => 'اختر مستوى واحداً على الأقل للربط.',
            'competition_level_ids.min' => 'اختر مستوى واحداً على الأقل للربط.',
            'competition_level_ids.*.distinct' => 'لا يمكن اختيار المستوى نفسه أكثر من مرة.',
        ])->validate();

        $levelIds = array_map('intval', $validated['competition_level_ids']);
        $levels = CompetitionLevel::query()
            ->whereIn('id', $levelIds)
            ->where('status', 'active')
            ->where(fn ($query) => $query->where('type', 'system')
                ->orWhere(fn ($owned) => $owned->where('type', 'organizer')->where('created_by', $request->user()->id)))
            ->get()
            ->keyBy('id');

        if ($levels->count() !== count(array_unique($levelIds))) {
            throw ValidationException::withMessages(['competition_level_ids' => 'بعض المستويات المختارة غير متاحة لهذا الحساب. حدّث الصفحة وحاول مرة أخرى.']);
        }

        $linkedCount = DB::transaction(function () use ($competition, $levels, $audit, $request, $sync): int {
            $lockedCompetition = Competition::query()->whereKey($competition->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $lockedCompetition);

            $linked = 0;
            foreach ($levels as $level) {
                $assignment = CompetitionLevelAssignment::query()
                    ->where('competition_id', $lockedCompetition->id)
                    ->where('competition_level_id', $level->id)
                    ->lockForUpdate()
                    ->first();
                $branch = CompetitionBranch::query()
                    ->where('competition_id', $lockedCompetition->id)
                    ->where('competition_level_id', $level->id)
                    ->first();

                if ($assignment && $branch) {
                    continue;
                }

                if ($assignment) {
                    $branch = $sync->createBranch([
                        'competition_id' => $lockedCompetition->id,
                        'min_age' => $assignment->min_age,
                        'max_age' => $assignment->max_age,
                        'total_score' => $assignment->total_score,
                        'passing_score' => $assignment->passing_score,
                    ], $level);
                } elseif ($branch) {
                    $sync->syncAssignmentFromBranch($branch, $level);
                } else {
                    $branch = $sync->createBranch([
                        'competition_id' => $lockedCompetition->id,
                        'min_age' => $level->default_min_age ?? 0,
                        'max_age' => $level->default_max_age ?? 120,
                        'total_score' => $level->default_total_score ?? 100,
                        'passing_score' => $level->default_passing_score ?? 60,
                    ], $level);
                }

                $audit->record($request->user()->id, 'created', $branch, null, null, $branch->only(['competition_id', 'competition_level_id', 'name']));
                $linked++;
            }

            return $linked;
        });

        $status = $linkedCount === 0
            ? 'المستويات المحددة مرتبطة بالفعل بهذه المسابقة؛ لم تُكرر أي علاقة.'
            : 'تم ربط '.match ($linkedCount) {
                1 => 'مستوى واحد',
                2 => 'مستويين',
                default => $linkedCount.' مستويات',
            }.' بالمسابقة بنجاح.';

        return redirect()->route('competitions.show', $competition)->with('status', $status);
    }

    public function editReusable(CompetitionLevel $competitionLevel)
    {
        abort_unless($competitionLevel->type === 'organizer' && (int) $competitionLevel->created_by === (int) auth()->id(), 403);

        $competitions = Competition::query()->where('created_by', auth()->id())->orderBy('title')->get();
        $selectedCompetitionIds = $competitionLevel->assignments()->pluck('competition_id')->map(fn ($id) => (int) $id)->all();

        return view('competition_branch.edit-reusable', compact('competitionLevel', 'competitions', 'selectedCompetitionIds'));
    }

    public function updateReusable(Request $request, CompetitionLevel $competitionLevel, CompetitionLevelAssignmentSyncService $sync)
    {
        abort_unless($competitionLevel->type === 'organizer' && (int) $competitionLevel->created_by === (int) auth()->id(), 403);

        $data = $this->validateReusableLevel($request);
        $competitionLevel->fill($data);
        if ($competitionLevel->isDirty() && $competitionLevel->compatibilityBranches()->get()->contains(fn (CompetitionBranch $branch) => $this->branchHasHistory($branch))) {
            return back()->withInput()->withErrors(['name' => 'لا يمكن تعديل بيانات مستوى مرتبط بسجلات تاريخية؛ يمكنك إدارة ارتباطه بمسابقات أخرى دون تغيير بياناته.']);
        }
        $selectedCompetitionIds = $request->exists('competition_ids')
            ? $this->validatedOrganizerCompetitionIds($request)
            : $competitionLevel->assignments()->pluck('competition_id')->map(fn ($id) => (int) $id)->all();
        $existingAssignments = $competitionLevel->assignments()->get()->keyBy('competition_id');
        $compatibilityBranches = CompetitionBranch::query()
            ->where('competition_level_id', $competitionLevel->id)
            ->whereIn('competition_id', $existingAssignments->keys())
            ->get()
            ->keyBy('competition_id');
        $requestedIds = collect($selectedCompetitionIds);
        $removedIds = $existingAssignments->keys()->diff($requestedIds);
        $addedIds = $requestedIds->diff($existingAssignments->keys());

        foreach ($removedIds as $competitionId) {
            $branch = $compatibilityBranches->get($competitionId);
            if ($branch && $this->branchHasHistory($branch)) {
                return back()->withInput()->withErrors(['competition_ids' => 'لا يمكن إزالة مسابقة لديها تسجيلات أو تقييمات أو نتائج محفوظة لهذا المستوى.']);
            }
        }

        if ($addedIds->isNotEmpty() && collect(['default_min_age', 'default_max_age', 'default_total_score', 'default_passing_score'])->contains(fn (string $key) => ! array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '')) {
            return back()->withInput()->withErrors(['default_total_score' => 'أكمل الأعمار والدرجات الافتراضية قبل ربط مسابقات إضافية.']);
        }

        DB::transaction(function () use ($competitionLevel, $data, $removedIds, $addedIds, $existingAssignments, $compatibilityBranches, $sync): void {
            $competitionLevel->update($data);

            foreach ($removedIds as $competitionId) {
                $assignment = $existingAssignments[$competitionId];
                $compatibilityBranches->get($competitionId)?->delete();
                $assignment->delete();
            }

            foreach ($addedIds as $competitionId) {
                $sync->createBranch([
                    'competition_id' => $competitionId,
                    'min_age' => $data['default_min_age'],
                    'max_age' => $data['default_max_age'],
                    'total_score' => $data['default_total_score'],
                    'passing_score' => $data['default_passing_score'],
                ], $competitionLevel);
            }
        });

        return redirect()->route('competition-branches.index')->with('status', 'تم تحديث المستوى بنجاح.');
    }

    /** @return list<int> */
    private function validatedOrganizerCompetitionIds(Request $request): array
    {
        $validated = Validator::make($request->only('competition_ids'), [
            'competition_ids' => ['nullable', 'array'],
            'competition_ids.*' => ['integer', 'distinct', 'exists:competitions,id'],
        ])->validate();
        $ids = array_values(array_unique(array_map('intval', $validated['competition_ids'] ?? [])));
        foreach ($ids as $id) {
            $competition = Competition::query()->find($id);
            if (! $competition || Gate::forUser($request->user())->denies('update', $competition)) {
                throw ValidationException::withMessages(['competition_ids' => 'اختر مسابقات تملك صلاحية إدارتها فقط.']);
            }
        }

        return $ids;
    }

    private function branchHasHistory(CompetitionBranch $branch): bool
    {
        return $branch->hasHistoricalRecords() || $branch->committees()->exists();
    }

    private function validateReusableLevel(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'memorization_amount' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_min_age' => ['nullable', 'integer', 'min:0'],
            'default_max_age' => ['nullable', 'integer', 'min:0'],
            'default_total_score' => ['nullable', 'numeric', 'min:0'],
            'default_passing_score' => ['nullable', 'numeric', 'min:0'],
        ], [], [
            'default_min_age' => 'الحد الأدنى للعمر',
            'default_max_age' => 'الحد الأقصى للعمر',
            'default_total_score' => 'الدرجة الكلية',
            'default_passing_score' => 'درجة النجاح',
        ]);

        $validator->after(function ($validator) use ($request): void {
            $hasMin = $request->filled('default_min_age');
            $hasMax = $request->filled('default_max_age');
            if ($hasMin xor $hasMax) {
                $validator->errors()->add($hasMin ? 'default_max_age' : 'default_min_age', $hasMin
                    ? 'يجب تحديد الحد الأقصى للعمر عند تحديد الحد الأدنى.'
                    : 'يجب تحديد الحد الأدنى للعمر عند تحديد الحد الأقصى.');
            } elseif ($hasMin && (int) $request->input('default_max_age') < (int) $request->input('default_min_age')) {
                $validator->errors()->add('default_max_age', 'يجب أن يكون الحد الأقصى للعمر أكبر من أو يساوي الحد الأدنى.');
            }

            $hasTotal = $request->filled('default_total_score');
            $hasPassing = $request->filled('default_passing_score');
            if ($hasTotal xor $hasPassing) {
                $validator->errors()->add($hasTotal ? 'default_passing_score' : 'default_total_score', $hasTotal
                    ? 'يجب تحديد درجة النجاح عند تحديد الدرجة الكلية.'
                    : 'يجب تحديد الدرجة الكلية عند تحديد درجة النجاح.');
            } elseif ($hasTotal && (float) $request->input('default_passing_score') > (float) $request->input('default_total_score')) {
                $validator->errors()->add('default_passing_score', 'درجة النجاح يجب ألا تتجاوز الدرجة الكلية.');
            }
        });

        return $validator->validate();
    }

    public function destroyReusable(CompetitionLevel $competitionLevel)
    {
        abort_unless($competitionLevel->type === 'organizer' && (int) $competitionLevel->created_by === (int) auth()->id(), 403);
        $used = $competitionLevel->isUsed();
        if ($used) {
            $competitionLevel->update(['status' => 'archived']);
        } else {
            $competitionLevel->delete();
        }

        return back()->with('status', $used ? 'تمت أرشفة المستوى لحفظ السجل التاريخي.' : 'تم حذف المستوى بنجاح.');
    }

    public function restoreReusable(CompetitionLevel $competitionLevel)
    {
        abort_unless($competitionLevel->type === 'organizer' && (int) $competitionLevel->created_by === (int) auth()->id(), 403);
        $competitionLevel->update(['status' => 'active']);

        return back()->with('status', 'تمت استعادة المستوى.');
    }

    public function storeExistingLevel(Competition $competition, StoreCompetitionBranchRequest $request, AuditLogService $audit, CompetitionLevelAssignmentSyncService $sync)
    {
        Gate::authorize('update', $competition);
        $data = $request->validated();
        $data['competition_id'] = $competition->id;
        $level = CompetitionLevel::findOrFail($data['competition_level_id']);
        $branch = $sync->createBranch($data, $level);
        $audit->record($request->user()->id, 'created', $branch, null, null, $branch->only(['competition_id', 'name']));

        return redirect()->route('competition-branches.index', ['competition_id' => $competition->id])
            ->with('status', 'تمت إضافة المستوى إلى المسابقة بنجاح.');
    }

    public function show(CompetitionBranch $competitionBranch)
    {
        Gate::authorize('view', $competitionBranch);
        $competitionBranch->load(['competition', 'level']);

        return view('competition_branch.show', compact('competitionBranch'));
    }

    public function edit(CompetitionBranch $competitionBranch)
    {
        Gate::authorize('update', $competitionBranch);

        return view('competition_branch.edit', [
            'competitionBranch' => $competitionBranch,
            'competitions' => Competition::query()
                ->when(auth()->user()->role === 'User', fn ($q) => $q->where('created_by', auth()->id()))
                ->orderBy('title')->get(),
        ]);
    }

    public function update(UpdateCompetitionBranchRequest $request, CompetitionBranch $competitionBranch, AuditLogService $audit, CompetitionLevelAssignmentSyncService $sync)
    {
        Gate::authorize('update', $competitionBranch);
        $old = $competitionBranch->getAttributes();
        $data = $request->validated();
        if ($competitionBranch->hasHistoricalRecords()) {
            return back()->withInput()->withErrors(['name' => 'لا يمكن تعديل مستوى مرتبط بسجلات تاريخية.']);
        }
        if ($competitionBranch->competition_id && empty($data['competition_id']) && ($competitionBranch->registrations()->exists() || $competitionBranch->committees()->exists() || $competitionBranch->evaluations()->exists() || $competitionBranch->results()->exists() || $competitionBranch->certificates()->exists())) {
            return back()->withInput()->withErrors(['competition_id' => 'لا يمكن إلغاء ربط مستوى مستخدم بسجلات تاريخية.']);
        }
        $competitionBranch->update($data);
        if (! $competitionBranch->competition_id) {
            CompetitionLevelAssignment::query()->where('competition_level_id', $competitionBranch->competition_level_id)->delete();
        }
        $sync->syncBranch($competitionBranch);
        $audit->record($request->user()->id, 'updated', $competitionBranch, null, $old, $competitionBranch->getAttributes());

        return redirect()->route('competition-branches.show', $competitionBranch)->with('status', 'تم تحديث مستوى المسابقة بنجاح.');
    }

    public function destroy(CompetitionBranch $competitionBranch, AuditLogService $audit)
    {
        Gate::authorize('delete', $competitionBranch);
        $hasHistory = $competitionBranch->registrations()->exists()
            || $competitionBranch->committees()->exists()
            || $competitionBranch->evaluations()->exists()
            || $competitionBranch->results()->exists()
            || $competitionBranch->certificates()->exists();

        if ($hasHistory) {
            return back()->with('error', 'لا يمكن حذف مستوى مرتبط بسجلات تاريخية.');
        }

        $old = $competitionBranch->getAttributes();
        DB::transaction(function () use ($competitionBranch): void {
            CompetitionLevelAssignment::query()
                ->where('competition_id', $competitionBranch->competition_id)
                ->where('competition_level_id', $competitionBranch->competition_level_id)
                ->delete();
            $competitionBranch->delete();
        });
        $audit->record(auth()->id(), 'deleted', $competitionBranch, $competitionBranch->getKey(), $old, null);

        return redirect()->route('competition-branches.index')->with('status', 'تم حذف مستوى المسابقة بنجاح.');
    }
}
