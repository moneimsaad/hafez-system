<?php

use App\Models\Committee;
use App\Models\CommitteeStudent;
use App\Models\Competition;
use App\Models\CompetitionBranch;
use App\Models\Evaluation;
use App\Models\Registration;
use App\Models\Result;
use App\Models\Student;
use App\Models\User;
use App\Services\EvaluationWriteService;
use Illuminate\Validation\ValidationException;

function bulkEvaluationFixture(int $students = 55): array
{
    $owner = User::factory()->create(['role' => 'User']);
    $judge = User::factory()->create(['role' => 'User']);
    $other = User::factory()->create(['role' => 'User']);
    $competition = Competition::create([
        'title' => 'مسابقة الإدخال الجماعي', 'created_by' => $owner->id,
        'competition_number' => 1, 'status' => 'active', 'publication_scope' => 'unlisted',
        'location' => 'المقر الرئيسي',
        'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(),
        'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3),
    ]);
    $branch = CompetitionBranch::create([
        'competition_id' => $competition->id, 'name' => 'المستوى الأساسي',
        'memorization_amount' => 1, 'min_age' => 7, 'max_age' => 18,
        'total_score' => 100, 'passing_score' => 60,
    ]);
    $committee = Committee::create([
        'competition_id' => $competition->id, 'branch_id' => $branch->id,
        'name' => 'لجنة الإدخال', 'exam_date' => now()->addDays(2), 'location' => 'المقر',
    ]);
    $committee->committeeJudges()->create(['judge_id' => $judge->id]);
    for ($i = 0; $i < $students; $i++) {
        $student = Student::create(['full_name' => "طالب اختبار {$i} ثلاثي", 'birth_date' => '2010-01-01', 'gender' => 'male', 'phone' => '010'.str_pad((string) ($i + 10000000), 8, '0', STR_PAD_LEFT), 'parent_phone' => '011'.str_pad((string) ($i + 10000000), 8, '0', STR_PAD_LEFT), 'address' => 'عنوان اختباري', 'city' => 'القاهرة', 'center_name' => 'مركز الاختبار']);
        $registration = Registration::create(['competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id, 'status' => 'approved', 'registered_at' => now()]);
        CommitteeStudent::create(['committee_id' => $committee->id, 'student_id' => $student->id, 'registration_id' => $registration->id]);
    }

    return compact('owner', 'judge', 'other', 'competition', 'branch', 'committee');
}

test('bulk evaluation entry is available to owner and assigned judge but not unrelated users', function () {
    $fixture = bulkEvaluationFixture(1);
    $fixture['competition']->update(['status' => 'Evaluation']);
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    $this->actingAs($admin)->get(route('committees.evaluations.bulk', $fixture['committee']))->assertOk();
    $this->actingAs($fixture['owner'])->get(route('committees.evaluations.bulk', $fixture['committee']))->assertOk();
    $this->actingAs($fixture['judge'])->get(route('committees.evaluations.bulk', $fixture['committee']))->assertOk();
    $this->actingAs($fixture['other'])->get(route('committees.evaluations.bulk', $fixture['committee']))->assertForbidden();
});

test('bulk evaluation entry explains the required lifecycle state on committee details', function () {
    $fixture = bulkEvaluationFixture(1);
    $states = [
        'Registration Open' => 'التسجيل مفتوح',
        'Registration Closed' => 'التسجيل مغلق',
        'Results Published' => 'النتائج منشورة',
        'Completed' => 'مكتملة',
    ];

    foreach ($states as $status => $label) {
        $fixture['competition']->update(['status' => $status]);
        $committeeUrl = route('committees.show', $fixture['committee']);
        $response = $this->actingAs($fixture['owner'])
            ->from($committeeUrl)
            ->get(route('committees.evaluations.bulk', $fixture['committee']));

        $response->assertRedirect($committeeUrl)
            ->assertSessionHasErrors([
                'competition_id' => "لا يمكن إدخال التقييمات لأن حالة المسابقة الحالية هي «{$label}». يتطلب إدخال التقييمات أن تكون الحالة «التقييم جارٍ».",
            ]);

        $this->get($committeeUrl)
            ->assertOk()
            ->assertSee("حالة المسابقة الحالية هي «{$label}»")
            ->assertSee('يتطلب إدخال التقييمات أن تكون الحالة «التقييم جارٍ».');
    }
});

test('unauthorized users remain forbidden before lifecycle validation', function () {
    $fixture = bulkEvaluationFixture(1);
    $fixture['competition']->update(['status' => 'Results Published']);

    $this->actingAs($fixture['other'])
        ->get(route('committees.evaluations.bulk', $fixture['committee']))
        ->assertForbidden();
});

test('bulk evaluation entry paginates fifty rows and preserves filters', function () {
    $fixture = bulkEvaluationFixture();
    $response = $this->actingAs($fixture['judge'])->get(route('committees.evaluations.bulk', [$fixture['committee'], 'search' => 'طالب اختبار', 'page' => 2]));
    $response->assertOk()
        ->assertSee('rows[51][registration_id]', false)
        ->assertSee('hafez-pagination', false)
        ->assertSee('عرض 51 إلى 55 من أصل 55 نتيجة')
        ->assertSee('aria-label="التنقل بين الصفحات"', false);
    expect($response->viewData('rows')->perPage())->toBe(50)
        ->and($response->viewData('rows')->total())->toBe(55)
        ->and($response->viewData('rows')->count())->toBe(5);
});

test('bulk evaluation saves complete rows and updates the same evaluator without duplicates', function () {
    $fixture = bulkEvaluationFixture(2);
    $registrations = Registration::query()->pluck('id');
    $payload = ['rows' => $registrations->mapWithKeys(fn ($id) => [$id => ['registration_id' => $id, 'scores' => [['score' => 40], ['score' => 20], ['score' => 20]]]])->all()];
    $this->actingAs($fixture['judge'])->post(route('committees.evaluations.bulk.store', $fixture['committee']), $payload)->assertRedirect();
    expect(Evaluation::where('judge_id', $fixture['judge']->id)->count())->toBe(2);
    $this->actingAs($fixture['judge'])->post(route('committees.evaluations.bulk.store', $fixture['committee']), $payload['rows'] ? $payload : [])->assertRedirect();
    expect(Evaluation::where('judge_id', $fixture['judge']->id)->count())->toBe(2);
});

test('blank bulk evaluation shows a no-change message and does not create an evaluation', function () {
    $fixture = bulkEvaluationFixture(1);
    $registration = Registration::firstOrFail();

    $this->actingAs($fixture['judge'])
        ->from(route('committees.evaluations.bulk', $fixture['committee']))
        ->post(route('committees.evaluations.bulk.store', $fixture['committee']), ['rows' => [
            $registration->id => ['registration_id' => $registration->id, 'scores' => [['score' => ''], ['score' => null], ['score' => '']]],
        ]])
        ->assertRedirect(route('committees.evaluations.bulk', [$fixture['committee'], 'page' => 1]))
        ->assertSessionHas('warning', 'لم يتم إدخال أي درجات، لذلك لم يُحفظ أي تقييم. أدخل درجات المعايير المطلوبة ثم حاول مرة أخرى.')
        ->assertSessionMissing('status');

    expect(Evaluation::count())->toBe(0);
});

test('zero is a valid score in bulk evaluation and is reported as saved', function () {
    $fixture = bulkEvaluationFixture(1);
    $registration = Registration::firstOrFail();

    $this->actingAs($fixture['judge'])
        ->post(route('committees.evaluations.bulk.store', $fixture['committee']), ['rows' => [
            $registration->id => ['registration_id' => $registration->id, 'scores' => [['score' => 0], ['score' => 0], ['score' => 0]]],
        ]])
        ->assertSessionHas('status', 'تم حفظ 1 تقييماً بنجاح.');

    expect((float) Evaluation::firstOrFail()->total_score)->toBe(0.0);
});

test('bulk evaluation saves stay on the current page while save and continue opens evaluations', function () {
    $fixture = bulkEvaluationFixture(1);
    $registration = Registration::query()->where('competition_id', $fixture['competition']->id)->firstOrFail();
    $rows = [
        $registration->id => [
            'registration_id' => $registration->id,
            'scores' => [['score' => 40], ['score' => 20], ['score' => 20]],
        ],
    ];

    $this->actingAs($fixture['judge'])->post(route('committees.evaluations.bulk.store', $fixture['committee']), [
        'rows' => $rows,
        'page' => 2,
        'save_and_next' => '0',
    ])->assertRedirect(route('committees.evaluations.bulk', [$fixture['committee'], 'page' => 2]));

    $this->actingAs($fixture['judge'])->post(route('committees.evaluations.bulk.store', $fixture['committee']), [
        'rows' => $rows,
        'page' => 2,
        'save_and_next' => '1',
    ])->assertRedirect(route('evaluations.index'));
});

test('bulk evaluation maps reordered registration ids to the exact students and updates only the selected row', function () {
    $fixture = bulkEvaluationFixture(3);
    $registrations = Registration::query()->where('competition_id', $fixture['competition']->id)->orderByDesc('id')->get();

    $payload = ['rows' => [
        $registrations[0]->id => ['registration_id' => $registrations[0]->id, 'scores' => [['score' => 33], ['score' => 20], ['score' => 20]]],
        $registrations[2]->id => ['registration_id' => $registrations[2]->id, 'scores' => [['score' => 11], ['score' => 20], ['score' => 20]]],
        $registrations[1]->id => ['registration_id' => $registrations[1]->id, 'scores' => [['score' => 22], ['score' => 20], ['score' => 20]]],
    ]];

    $this->actingAs($fixture['judge'])->post(route('committees.evaluations.bulk.store', $fixture['committee']), $payload)->assertRedirect();

    $scores = Evaluation::where('judge_id', $fixture['judge']->id)->pluck('memorization_score', 'registration_id');
    expect((float) $scores[$registrations[0]->id])->toBe(33.0)
        ->and((float) $scores[$registrations[1]->id])->toBe(22.0)
        ->and((float) $scores[$registrations[2]->id])->toBe(11.0);

    $update = ['rows' => [
        $registrations[1]->id => ['registration_id' => $registrations[1]->id, 'scores' => [['score' => 44], ['score' => 20], ['score' => 20]]],
    ]];
    $this->actingAs($fixture['judge'])->post(route('committees.evaluations.bulk.store', $fixture['committee']), $update)->assertRedirect();

    expect((float) Evaluation::where('judge_id', $fixture['judge']->id)->where('registration_id', $registrations[0]->id)->value('memorization_score'))->toBe(33.0)
        ->and((float) Evaluation::where('judge_id', $fixture['judge']->id)->where('registration_id', $registrations[1]->id)->value('memorization_score'))->toBe(44.0)
        ->and((float) Evaluation::where('judge_id', $fixture['judge']->id)->where('registration_id', $registrations[2]->id)->value('memorization_score'))->toBe(11.0)
        ->and(Evaluation::where('judge_id', $fixture['judge']->id)->count())->toBe(3);
});

test('bulk evaluation rejects partially completed rows atomically', function () {
    $fixture = bulkEvaluationFixture(2);
    $registrations = Registration::query()->pluck('id');
    $bulkUrl = route('committees.evaluations.bulk', [$fixture['committee'], 'page' => 1]);
    $response = $this->actingAs($fixture['judge'])->from($bulkUrl)
        ->post(route('committees.evaluations.bulk.store', $fixture['committee']), ['rows' => [
            ['registration_id' => $registrations[0], 'scores' => [['score' => 40], ['score' => 20], ['score' => 20]]],
            ['registration_id' => $registrations[1], 'scores' => [['score' => 40], ['score' => 20], ['score' => '']]],
        ], 'page' => 1, 'save_and_next' => '1']);
    $response->assertRedirect($bulkUrl)->assertSessionHasErrors();
    expect(Evaluation::count())->toBe(0);
});

test('bulk evaluation rejects a stale assignment after registration is rejected', function () {
    $fixture = bulkEvaluationFixture(1);
    $registration = Registration::firstOrFail();
    $registration->update(['status' => 'rejected']);

    $this->actingAs($fixture['judge'])->post(route('committees.evaluations.bulk.store', $fixture['committee']), [
        'rows' => [['registration_id' => $registration->id, 'scores' => [['score' => 40], ['score' => 20], ['score' => 20]]]],
    ])->assertSessionHasErrors('rows.0.registration_id');

    expect(Evaluation::count())->toBe(0);
});

test('final results prevent evaluation edits through bulk and autosave', function () {
    $fixture = bulkEvaluationFixture(1);
    $registration = Registration::firstOrFail();
    $scores = [['score' => 40], ['score' => 20], ['score' => 20]];
    $url = route('committees.evaluations.autosave', [$fixture['committee'], $registration]);
    $this->actingAs($fixture['judge'])->patchJson($url, ['registration_id' => $registration->id, 'scores' => $scores])->assertOk();
    Result::create(['competition_id' => $registration->competition_id, 'branch_id' => $registration->branch_id,
        'student_id' => $registration->student_id, 'registration_id' => $registration->id,
        'final_score' => 80, 'percentage' => 80, 'rank' => 1, 'result_status' => 'successful']);

    $changed = [['score' => 10], ['score' => 20], ['score' => 20]];
    $this->patchJson($url, ['registration_id' => $registration->id, 'scores' => $changed])
        ->assertUnprocessable()->assertJsonValidationErrors('registration_id');
    $this->post(route('committees.evaluations.bulk.store', $fixture['committee']), [
        'rows' => [['registration_id' => $registration->id, 'scores' => $changed]],
    ])->assertSessionHasErrors('rows.0.registration_id');
    expect((float) Evaluation::firstOrFail()->total_score)->toBe(80.0)
        ->and((float) $registration->fresh()->result->final_score)->toBe(80.0);
    $this->get(route('committees.evaluations.bulk', $fixture['committee']))
        ->assertOk()->assertSee('النتيجة نهائية ولا يمكن تعديل التقييم.');
});

test('individual evaluation submission is rejected after a result exists', function () {
    $fixture = bulkEvaluationFixture(1);
    $registration = Registration::firstOrFail();
    Result::create(['competition_id' => $registration->competition_id, 'branch_id' => $registration->branch_id,
        'student_id' => $registration->student_id, 'registration_id' => $registration->id,
        'final_score' => 80, 'percentage' => 80, 'rank' => 1, 'result_status' => 'successful']);
    $this->actingAs($fixture['owner'])->post(route('evaluations.store'), [
        'competition_id' => $registration->competition_id, 'branch_id' => $registration->branch_id,
        'student_id' => $registration->student_id, 'registration_id' => $registration->id,
        'judge_id' => $fixture['owner']->id, 'scores' => [['score' => 40], ['score' => 20], ['score' => 20]],
    ])->assertSessionHasErrors('registration_id');
    expect(Evaluation::count())->toBe(0);
});

test('protected evaluation write rechecks final results inside its transaction', function () {
    $fixture = bulkEvaluationFixture(1);
    $registration = Registration::firstOrFail();
    Result::create(['competition_id' => $registration->competition_id, 'branch_id' => $registration->branch_id,
        'student_id' => $registration->student_id, 'registration_id' => $registration->id,
        'final_score' => 80, 'percentage' => 80, 'rank' => 1, 'result_status' => 'successful']);
    $called = false;
    expect(fn () => app(EvaluationWriteService::class)->write($fixture['competition']->id, [$registration->id], function () use (&$called) {
        $called = true;
    }))->toThrow(ValidationException::class);
    expect($called)->toBeFalse();
});

test('organizer can generate results from their evaluation without a linked judge account', function () {
    $fixture = bulkEvaluationFixture(1);
    $fixture['committee']->committeeJudges()->delete();
    $registration = Registration::firstOrFail();
    $this->actingAs($fixture['owner'])->post(route('results.generate'), [
        'competition_id' => $fixture['competition']->id, 'branch_id' => $fixture['branch']->id,
    ])->assertSessionHasErrors('branch_id');
    $this->patchJson(route('committees.evaluations.autosave', [$fixture['committee'], $registration]), [
        'registration_id' => $registration->id, 'scores' => [['score' => 40], ['score' => 20], ['score' => 20]],
    ])->assertOk();
    $this->post(route('results.generate'), [
        'competition_id' => $fixture['competition']->id, 'branch_id' => $fixture['branch']->id,
    ])->assertSessionHasNoErrors();
    expect((float) $registration->fresh()->result->final_score)->toBe(80.0);
});

test('evaluation and result endpoints reject registrations and levels from another owned competition', function () {
    $first = bulkEvaluationFixture(1);
    $second = bulkEvaluationFixture(1);
    $second['competition']->update(['created_by' => $first['owner']->id, 'competition_number' => 2]);
    $foreignRegistration = Registration::where('competition_id', $second['competition']->id)->firstOrFail();
    $scores = [['score' => 40], ['score' => 20], ['score' => 20]];
    $this->actingAs($first['owner'])->patchJson(route('committees.evaluations.autosave', [$first['committee'], $foreignRegistration]), [
        'registration_id' => $foreignRegistration->id, 'scores' => $scores,
    ])->assertUnprocessable()->assertJsonValidationErrors('registration_id');
    $this->post(route('committees.evaluations.bulk.store', $first['committee']), [
        'rows' => [['registration_id' => $foreignRegistration->id, 'scores' => $scores]],
    ])->assertSessionHasErrors('rows.0.registration_id');
    $this->post(route('results.generate'), ['competition_id' => $first['competition']->id, 'branch_id' => $second['branch']->id])
        ->assertSessionHasErrors('branch_id');
    expect(Evaluation::count())->toBe(0)->and(Result::count())->toBe(0);
});

test('bulk evaluation attaches Arabic maximum error to the submitted registration row', function () {
    $fixture = bulkEvaluationFixture(1);
    $registration = Registration::query()->where('competition_id', $fixture['competition']->id)->first();

    $response = $this->actingAs($fixture['judge'])->from(route('committees.evaluations.bulk', $fixture['committee']))
        ->post(route('committees.evaluations.bulk.store', $fixture['committee']), ['rows' => [
            $registration->id => ['registration_id' => $registration->id, 'scores' => [['score' => 60], ['score' => 20], ['score' => 20]]],
        ]]);

    $response->assertRedirect()
        ->assertSessionHasErrors(["rows.{$registration->id}.scores.0.score" => 'لا يمكن أن تتجاوز درجة الحفظ 50.']);
});

test('autosave creates and updates one evaluation by stable registration id', function () {
    $fixture = bulkEvaluationFixture(2);
    $registration = Registration::query()->where('competition_id', $fixture['competition']->id)->first();
    $url = route('committees.evaluations.autosave', [$fixture['committee'], $registration]);

    $this->actingAs($fixture['judge'])->patchJson($url, [
        'registration_id' => $registration->id,
        'scores' => [['score' => 40], ['score' => 20], ['score' => 20]],
    ])->assertOk()->assertJsonPath('message', 'تم الحفظ');
    expect(Evaluation::where('judge_id', $fixture['judge']->id)->count())->toBe(1)
        ->and((float) Evaluation::where('registration_id', $registration->id)->value('memorization_score'))->toBe(40.0);

    $this->actingAs($fixture['judge'])->patchJson($url, [
        'registration_id' => $registration->id,
        'scores' => [['score' => 45], ['score' => 20], ['score' => 20]],
    ])->assertOk();
    expect(Evaluation::where('judge_id', $fixture['judge']->id)->count())->toBe(1)
        ->and((float) Evaluation::where('registration_id', $registration->id)->value('memorization_score'))->toBe(45.0);
});

test('autosave enforces evaluator access and score validation', function () {
    $fixture = bulkEvaluationFixture(1);
    $registration = Registration::query()->where('competition_id', $fixture['competition']->id)->first();
    $url = route('committees.evaluations.autosave', [$fixture['committee'], $registration]);

    $this->actingAs($fixture['other'])->patchJson($url, ['registration_id' => $registration->id, 'scores' => [['score' => 40], ['score' => 20], ['score' => 20]]])->assertForbidden();
    $this->actingAs($fixture['judge'])->patchJson($url, ['registration_id' => $registration->id, 'scores' => [['score' => 60], ['score' => 20], ['score' => 20]]])
        ->assertStatus(422)->assertJsonValidationErrors('scores.0.score');
    expect(Evaluation::count())->toBe(0);
});

test('autosave rejects every score above its configured maximum and negative values without writing', function () {
    $fixture = bulkEvaluationFixture(1);
    $registration = Registration::query()->where('competition_id', $fixture['competition']->id)->first();
    $url = route('committees.evaluations.autosave', [$fixture['committee'], $registration]);
    foreach ([[60, 20, 20], [40, 26, 20], [40, 20, 26], [-1, 20, 20]] as $scores) {
        $response = $this->actingAs($fixture['judge'])->patchJson($url, ['registration_id' => $registration->id, 'scores' => array_map(fn ($score) => ['score' => $score], $scores)]);
        $response->assertStatus(422)->assertJsonStructure(['errors']);
    }
    expect(Evaluation::count())->toBe(0);
});

test('autosave accepts inclusive score boundaries and invalid edits preserve stored values', function () {
    $fixture = bulkEvaluationFixture(1);
    $registration = Registration::query()->where('competition_id', $fixture['competition']->id)->first();
    $url = route('committees.evaluations.autosave', [$fixture['committee'], $registration]);
    $this->actingAs($fixture['judge'])->patchJson($url, ['registration_id' => $registration->id, 'scores' => [['score' => 50], ['score' => 25], ['score' => 25]]])->assertOk();
    $this->actingAs($fixture['judge'])->patchJson($url, ['registration_id' => $registration->id, 'scores' => [['score' => 450], ['score' => 25], ['score' => 25]]])->assertStatus(422);
    expect(Evaluation::count())->toBe(1)->and((float) Evaluation::first()->memorization_score)->toBe(50.0);
});
