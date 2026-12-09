<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignCommitteeJudgesRequest;
use App\Http\Requests\AssignCommitteeStudentsRequest;
use App\Http\Requests\StoreCommitteeManualJudgeRequest;
use App\Http\Requests\StoreCommitteeRequest;
use App\Http\Requests\UpdateCommitteeRequest;
use App\Models\Certificate;
use App\Models\Committee;
use App\Models\CommitteeJudge;
use App\Models\CommitteeManualJudge;
use App\Models\CommitteeStudent;
use App\Models\Competition;
use App\Models\CompetitionBranch;
use App\Models\Evaluation;
use App\Models\Registration;
use App\Models\Result;
use App\Services\AuditLogService;
use App\Services\CompetitionLifecycleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CommitteeController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', Committee::class);
        $authorizedQuery = Committee::query()
            ->when(auth()->user()->role === 'User', fn ($q) => $q->whereHas('competition', fn ($c) => $c->where('created_by', auth()->id())));

        $query = (clone $authorizedQuery)
            ->with(['competition', 'competitionBranch'])
            ->withCount(['users', 'manualJudges', 'students'])
            ->latest();
        if ($search = request('search')) {
            $query->where(function ($scope) use ($search) {
                $scope->where('name', 'like', "%{$search}%")
                    ->orWhereHas('competition', fn ($competition) => $competition->where('title', 'like', "%{$search}%"))
                    ->orWhereHas('competitionBranch', fn ($branch) => $branch->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('users', fn ($judge) => $judge->where('name', 'like', "%{$search}%"));
            });
        }
        $query->when(request('competition_id'), fn ($q, $id) => $q->where('competition_id', $id));
        $query->when(request('branch_id'), fn ($q, $id) => $q->where('branch_id', $id));

        $competitionIds = (clone $authorizedQuery)->select('competition_id')->distinct();
        $branchIds = (clone $authorizedQuery)->select('branch_id')->distinct();
        $authorizedCommitteeIds = (clone $authorizedQuery)->select('id');
        $linkedJudgeCount = CommitteeJudge::query()->whereIn('committee_id', $authorizedCommitteeIds)->count();
        $manualJudgeCount = CommitteeManualJudge::query()->whereIn('committee_id', $authorizedCommitteeIds)->count();

        return view('committee.index', [
            'committees' => $query->paginate(15)->withQueryString(),
            'competitions' => Competition::query()->whereIn('id', $competitionIds)->orderBy('title')->get(),
            'branches' => CompetitionBranch::query()->with('competition')->whereIn('id', $branchIds)->orderBy('name')->get(),
            'summary' => [
                'committees' => (clone $authorizedQuery)->count(),
                'judges' => $linkedJudgeCount + $manualJudgeCount,
                'students' => CommitteeStudent::query()->whereIn('committee_id', $authorizedCommitteeIds)->count(),
            ],
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Committee::class);

        return view('committee.create', [
            'competitions' => Competition::query()->when(auth()->user()->role === 'User', fn ($q) => $q->where('created_by', auth()->id()))->orderBy('title')->get(),
            'branches' => CompetitionBranch::query()->with('competition')->when(auth()->user()->role === 'User', fn ($q) => $q->whereHas('competition', fn ($c) => $c->where('created_by', auth()->id())))->orderBy('name')->get(),
        ]);
    }

    public function store(StoreCommitteeRequest $request, AuditLogService $audit, CompetitionLifecycleService $lifecycle)
    {
        Gate::authorize('create', Committee::class);
        $lifecycle->assertAllowsCommitteeManagement(Competition::findOrFail($request->integer('competition_id')));
        $committee = Committee::create($request->validated());
        $audit->record($request->user()->id, 'created', $committee, null, null, $committee->only(['competition_id', 'branch_id', 'name', 'exam_date', 'location']));

        return redirect()->route('committees.show', $committee)->with('status', 'تم إنشاء اللجنة بنجاح.');
    }

    public function show(Committee $committee)
    {
        Gate::authorize('view', $committee);
        // Do not load platform User records for this screen. Linking platform
        // judge accounts is intentionally unavailable until its secure flow is
        // complete, and a committee owner must not browse the user directory.
        $committee->load(['competition', 'competitionBranch', 'committeeJudges', 'manualJudges']);
        $committee->loadCount('students');
        $assignedRegistrationIds = CommitteeStudent::query()
            ->where('committee_id', $committee->id)
            ->pluck('registration_id')
            ->all();
        $eligibleRegistrations = $this->eligibleRegistrations($committee)->with('student');

        return view('committee.show', [
            'committee' => $committee,
            'registrations' => $eligibleRegistrations->orderBy('id')->paginate(50)->withQueryString(),
            'eligibleRegistrationCount' => $this->eligibleRegistrations($committee)->count(),
            'assignedRegistrationIds' => $assignedRegistrationIds,
            'platformJudgeLinkingEnabled' => (bool) config('features.platform_judge_account_linking', false),
        ]);
    }

    public function edit(Committee $committee)
    {
        Gate::authorize('update', $committee);

        return view('committee.edit', [
            'committee' => $committee,
            'competitions' => Competition::query()->when(auth()->user()->role === 'User', fn ($q) => $q->where('created_by', auth()->id()))->orderBy('title')->get(),
            'branches' => CompetitionBranch::query()->with('competition')->when(auth()->user()->role === 'User', fn ($q) => $q->whereHas('competition', fn ($c) => $c->where('created_by', auth()->id())))->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateCommitteeRequest $request, Committee $committee, AuditLogService $audit, CompetitionLifecycleService $lifecycle)
    {
        Gate::authorize('update', $committee);
        $lifecycle->assertAllowsCommitteeManagement(Competition::findOrFail($request->integer('competition_id')));
        $old = $committee->getAttributes();
        $committee->update($request->validated());
        $audit->record($request->user()->id, 'updated', $committee, null, $old, $committee->getAttributes());

        return redirect()->route('committees.show', $committee)->with('status', 'تم تحديث اللجنة بنجاح.');
    }

    public function destroy(Committee $committee, AuditLogService $audit)
    {
        Gate::authorize('delete', $committee);
        $old = $committee->getAttributes();
        $committee->delete();
        $audit->record(auth()->id(), 'deleted', $committee, $committee->getKey(), $old, null);

        return redirect()->route('committees.index')->with('status', 'تم حذف اللجنة بنجاح.');
    }

    public function assignJudges(AssignCommitteeJudgesRequest $request, Committee $committee, CompetitionLifecycleService $lifecycle)
    {
        Gate::authorize('assignJudges', $committee);
        if (! config('features.platform_judge_account_linking', false)) {
            return back()->with('warning', 'هذه الميزة قيد التطوير وستكون متاحة قريبًا.');
        }

        $lifecycle->assertAllowsCommitteeAssignment($committee->competition()->firstOrFail());
        // Legacy judge-id payloads are deliberately treated as the same
        // unavailable feature. No account lookup or relation mutation occurs.
        $request->validated();

        return back()->with('warning', 'هذه الميزة قيد التطوير وستكون متاحة قريبًا.');
    }

    public function storeManualJudge(StoreCommitteeManualJudgeRequest $request, Committee $committee, AuditLogService $audit, CompetitionLifecycleService $lifecycle)
    {
        Gate::authorize('assignJudges', $committee);
        $lifecycle->assertAllowsCommitteeAssignment($committee->competition()->firstOrFail());
        $manualJudge = CommitteeManualJudge::create(['committee_id' => $committee->id, 'name' => $request->validated('name')]);
        $audit->record($request->user()->id, 'manual_judge_added', $committee, null, null, ['manual_judge_id' => $manualJudge->id, 'name' => $manualJudge->name]);

        return back()->with('status', 'تمت إضافة الحكم بالاسم بنجاح.');
    }

    public function destroyManualJudge(Committee $committee, CommitteeManualJudge $manualJudge, AuditLogService $audit, CompetitionLifecycleService $lifecycle)
    {
        Gate::authorize('assignJudges', $committee);
        $lifecycle->assertAllowsCommitteeAssignment($committee->competition()->firstOrFail());
        abort_unless($manualJudge->committee_id === $committee->id, 404);
        $old = $manualJudge->only(['id', 'name']);
        $manualJudge->delete();
        $audit->record(auth()->id(), 'manual_judge_deleted', $committee, null, $old, null);

        return back()->with('status', 'تم حذف الحكم بالاسم.');
    }

    public function assignStudents(AssignCommitteeStudentsRequest $request, Committee $committee, AuditLogService $audit, CompetitionLifecycleService $lifecycle)
    {
        Gate::authorize('assignStudents', $committee);
        $lifecycle->assertAllowsCommitteeAssignment($committee->competition()->firstOrFail());
        $old = CommitteeStudent::query()->where('committee_id', $committee->id)->pluck('registration_id')->all();
        $registrationIds = $request->validated('registration_ids', []);
        $visibleRegistrationIds = $request->validated('visible_registration_ids', []);
        $selectAll = $request->boolean('select_all_accepted');
        $clearAll = $request->boolean('clear_all');
        $eligible = $this->eligibleRegistrations($committee);

        // Preserve the existing endpoint contract for integrations/tests that
        // submit selected registrations without a paginated visible-id list.
        $visibleRegistrationIds = $visibleRegistrationIds ?: $registrationIds;

        if (! $selectAll && ! $clearAll && $registrationIds !== []) {
            $eligibleSelected = (clone $eligible)->whereIn('id', $registrationIds)->count();
            if ($eligibleSelected !== count($registrationIds)) {
                return back()->withErrors(['registration_ids' => 'يمكن اختيار الطلاب المقبولين في مستوى هذه اللجنة فقط.']);
            }
        }
        if (! $selectAll && ! $clearAll && $visibleRegistrationIds !== []) {
            $eligibleVisible = (clone $eligible)->whereIn('id', $visibleRegistrationIds)->count();
            if ($eligibleVisible !== count($visibleRegistrationIds)) {
                return back()->withErrors(['registration_ids' => 'لا يمكن تحديث إلا الطلاب المقبولين في مستوى هذه اللجنة.']);
            }
        }

        DB::transaction(function () use ($committee, $registrationIds, $visibleRegistrationIds, $selectAll, $clearAll, $eligible, $lifecycle): void {
            // Evaluation writes and result generation take this same lock so
            // they cannot start between the artifact check and the move.
            $competition = Competition::query()->whereKey($committee->competition_id)->lockForUpdate()->firstOrFail();
            $lifecycle->assertAllowsCommitteeAssignment($competition);
            $committee = Committee::query()->whereKey($committee->id)->lockForUpdate()->firstOrFail();
            $currentIds = CommitteeStudent::query()->where('committee_id', $committee->id)->pluck('registration_id')->all();

            if ($clearAll) {
                $targetIds = [];
                $removeIds = $currentIds;
            } elseif ($selectAll) {
                $targetIds = (clone $eligible)->pluck('id')->all();
                $removeIds = array_values(array_diff($currentIds, $targetIds));
            } else {
                if ($visibleRegistrationIds === []) {
                    return;
                }
                $selectedVisibleIds = array_values(array_intersect($registrationIds, $visibleRegistrationIds));
                $removeIds = array_values(array_diff(array_intersect($currentIds, $visibleRegistrationIds), $selectedVisibleIds));
                $targetIds = $selectedVisibleIds;
            }

            $candidateIds = array_values(array_unique(array_merge($removeIds, $targetIds)));
            if ($candidateIds !== []) {
                Registration::query()->whereIn('id', $candidateIds)->orderBy('id')->lockForUpdate()->get(['id']);
            }

            // Assigning a registration already owned by another committee is a
            // move. Treat only committees for the same competition/level as
            // sources, and never move the registration across its own context.
            $sourceAssignments = CommitteeStudent::query()
                ->whereIn('registration_id', $targetIds)
                ->where('committee_id', '!=', $committee->id)
                ->whereHas('committee', fn ($query) => $query
                    ->where('competition_id', $committee->competition_id)
                    ->where('branch_id', $committee->branch_id))
                ->lockForUpdate()
                ->get(['id', 'registration_id']);
            $movedIds = $sourceAssignments->pluck('registration_id')->unique()->all();
            $changedIds = array_values(array_unique(array_merge($removeIds, $movedIds)));
            $this->assertRegistrationsHaveNoAssessmentData($changedIds);

            if ($removeIds !== []) {
                CommitteeStudent::query()->where('committee_id', $committee->id)->whereIn('registration_id', $removeIds)->delete();
            }

            if ($movedIds !== []) {
                CommitteeStudent::query()->whereIn('id', $sourceAssignments->pluck('id'))->delete();
            }

            $existingTargetIds = CommitteeStudent::query()->where('committee_id', $committee->id)->pluck('registration_id')->all();
            $addIds = array_values(array_diff($targetIds, $existingTargetIds));
            $selected = (clone $eligible)->whereIn('id', $addIds)->get(['id', 'student_id']);
            if ($selected->count() !== count($addIds)) {
                throw ValidationException::withMessages(['registration_ids' => 'تعذر تحديث الإسناد؛ تأكد أن المتسابق ما زال مقبولًا في مستوى اللجنة.']);
            }
            if ($selected->isNotEmpty()) {
                CommitteeStudent::query()->insert($selected->map(fn ($registration) => [
                    'committee_id' => $committee->id,
                    'student_id' => $registration->student_id,
                    'registration_id' => $registration->id,
                ])->all());
            }
        });
        $new = CommitteeStudent::query()->where('committee_id', $committee->id)->pluck('registration_id')->all();
        $audit->record($request->user()->id, 'students_assigned', $committee, null, ['registration_ids' => $old], ['registration_ids' => $new]);

        return back()->with('status', 'تم تحديث طلاب اللجنة بنجاح.');
    }

    private function assertRegistrationsHaveNoAssessmentData(array $registrationIds): void
    {
        if ($registrationIds === []) {
            return;
        }

        $hasEvaluations = Evaluation::query()->whereIn('registration_id', $registrationIds)->exists();
        $hasResults = Result::query()->whereIn('registration_id', $registrationIds)->exists();
        $hasCertificates = Certificate::query()->whereIn('result_id', Result::query()
            ->select('id')
            ->whereIn('registration_id', $registrationIds))->exists();

        if ($hasEvaluations || $hasResults || $hasCertificates) {
            throw ValidationException::withMessages([
                'registration_ids' => 'لا يمكن تغيير لجنة المتسابق بعد حفظ تقييم أو نشر نتيجة أو إصدار شهادة.',
            ]);
        }
    }

    private function eligibleRegistrations(Committee $committee)
    {
        return Registration::query()
            ->where('competition_id', $committee->competition_id)
            ->where('branch_id', $committee->branch_id)
            ->where('status', 'approved')
            ->when(request('student_search'), function ($query, $search) {
                $query->where(fn ($scope) => $scope->where('registration_number', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($student) => $student->where('full_name', 'like', "%{$search}%")));
            });
    }
}
