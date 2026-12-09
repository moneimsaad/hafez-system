<?php

use App\Models\Competition;
use App\Models\CompetitionBranch;
use App\Models\CompetitionLevel;
use App\Models\CompetitionLevelAssignment;
use App\Models\Registration;
use App\Models\Student;
use App\Models\User;

function reusableLevelCompetition(User $owner): Competition
{
    return Competition::create([
        'title' => 'مسابقة المستويات', 'registration_start_date' => now()->subDay(),
        'registration_end_date' => now()->addDay(), 'exam_start_date' => now()->addDays(2),
        'exam_end_date' => now()->addDays(3), 'location' => 'المركز',
        'status' => 'Open for Registration', 'created_by' => $owner->id,
    ]);
}

function reusableLevelPayload(array $overrides = []): array
{
    return array_replace([
        'reusable_level' => 1,
        'name' => 'مستوى مستقل',
        'description' => 'مستوى قابل لإعادة الاستخدام',
        'memorization_amount' => 'خمسة أجزاء',
        'default_min_age' => 8,
        'default_max_age' => 15,
        'default_total_score' => 100,
        'default_passing_score' => 60,
    ], $overrides);
}

test('organizer canonical levels index shows only owned defaults and reusable levels with one sidebar entry', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $other = User::factory()->create(['role' => 'User', 'status' => 'active']);
    CompetitionLevel::create(['name' => 'خمسة أجزاء', 'memorization_amount' => 'خمسة أجزاء', 'type' => 'organizer', 'created_by' => $owner->id, 'status' => 'active']);
    CompetitionLevel::create(['name' => 'مستوى المالك', 'memorization_amount' => 'مخصص', 'type' => 'organizer', 'created_by' => $owner->id, 'status' => 'active']);
    CompetitionLevel::create(['name' => 'مستوى أجنبي', 'memorization_amount' => 'مخصص', 'type' => 'organizer', 'created_by' => $other->id, 'status' => 'active']);

    $response = $this->actingAs($owner)->get(route('competition-branches.index'));

    $response->assertOk()->assertSee('مستويات مسابقاتي')->assertSee('خمسة أجزاء')
        ->assertSee('مستوى المالك')->assertDontSee('مستوى أجنبي')->assertSee('تعديل')->assertSee('حذف')
        ->assertSee('href="'.route('competition-branches.index').'"', false);
    // The responsive layout renders the same single navigation entry once in each
    // sidebar variant (desktop and mobile), without a second levels destination.
    expect(substr_count($response->getContent(), 'aria-label="مستويات مسابقاتي"'))->toBe(2);
});

test('canonical levels table exposes defaults and usage without archive actions', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $competition = reusableLevelCompetition($owner);
    $used = CompetitionLevel::create([
        'name' => 'مستوى مستخدم ظاهر', 'memorization_amount' => 'خمسة أجزاء', 'description' => 'وصف مختصر',
        'type' => 'organizer', 'created_by' => $owner->id, 'status' => 'active',
        'default_min_age' => 8, 'default_max_age' => 15, 'default_total_score' => 100, 'default_passing_score' => 60,
    ]);
    $unused = CompetitionLevel::create([
        'name' => 'مستوى غير مستخدم ظاهر', 'memorization_amount' => 'جزء واحد', 'type' => 'organizer', 'created_by' => $owner->id, 'status' => 'active',
    ]);
    CompetitionLevelAssignment::create(['competition_id' => $competition->id, 'competition_level_id' => $used->id, 'min_age' => 10, 'max_age' => 17, 'total_score' => 100, 'passing_score' => 65]);

    $response = $this->actingAs($owner)->get(route('competition-branches.index'));
    $response->assertOk()->assertSee('العمر الافتراضي')->assertSee('الدرجات')->assertSee('الاستخدام')
        ->assertSee('8 – 15 سنة')->assertSee('الكلية:')->assertSee('النجاح:')
        ->assertSee('مستخدم في 1 مسابقة')->assertSee('غير مستخدم')
        ->assertSee('وصف مختصر')->assertSee('تعديل')->assertSee('حذف')->assertDontSee('أرشفة')->assertDontSee('استعادة');
    expect(substr_count($response->getContent(), 'hafez-levels-table'))->toBeGreaterThan(0);
});

test('organizer can create, edit, and delete an unused reusable level without an assignment or compatibility branch', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);

    $this->actingAs($owner)->get(route('competition-branches.create'))
        ->assertOk()->assertSee('إنشاء مستوى جديد')->assertSee('اسم المستوى')
        ->assertSee('مقدار الحفظ')->assertSee('الحد الأدنى للعمر')
        ->assertSee('الحد الأقصى للعمر')->assertSee('الدرجة الكلية')->assertSee('درجة النجاح');

    $this->post(route('competition-branches.store'), reusableLevelPayload())
        ->assertRedirect(route('competition-branches.index'));
    $level = CompetitionLevel::where('name', 'مستوى مستقل')->firstOrFail();
    expect($level->only(['type', 'created_by', 'status', 'default_min_age', 'default_max_age', 'default_total_score', 'default_passing_score']))->toMatchArray([
        'type' => 'organizer', 'created_by' => $owner->id, 'status' => 'active',
        'default_min_age' => 8, 'default_max_age' => 15, 'default_total_score' => '100.00', 'default_passing_score' => '60.00',
    ])->and(CompetitionLevelAssignment::where('competition_level_id', $level->id)->exists())->toBeFalse()
        ->and(CompetitionBranch::where('competition_level_id', $level->id)->exists())->toBeFalse();

    $this->put(route('competition-branches.update', $level), reusableLevelPayload([
        'name' => 'المستوى المعدل', 'reusable_level' => null,
    ]))->assertRedirect(route('competition-branches.index'));
    expect($level->fresh()->name)->toBe('المستوى المعدل');

    $this->delete(route('competition-branches.destroy', $level))->assertRedirect();
    expect(CompetitionLevel::find($level->id))->toBeNull();
});

test('reusable default settings validate as optional complete age and score pairs', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $this->actingAs($owner);

    $this->from(route('competition-branches.create'))->post(route('competition-branches.store'), reusableLevelPayload([
        'default_min_age' => 16, 'default_max_age' => 10,
    ]))->assertRedirect()->assertSessionHasErrors('default_max_age');
    $this->from(route('competition-branches.create'))->post(route('competition-branches.store'), reusableLevelPayload([
        'default_total_score' => 60, 'default_passing_score' => 70,
    ]))->assertRedirect()->assertSessionHasErrors('default_passing_score');
    $this->post(route('competition-branches.store'), reusableLevelPayload([
        'name' => 'مستوى بدون قيم افتراضية',
        'default_min_age' => null, 'default_max_age' => null,
        'default_total_score' => null, 'default_passing_score' => null,
    ]))->assertRedirect(route('competition-branches.index'));

    $level = CompetitionLevel::where('name', 'مستوى بدون قيم افتراضية')->firstOrFail();
    expect($level->default_min_age)->toBeNull()->and($level->default_max_age)->toBeNull()
        ->and($level->default_total_score)->toBeNull()->and($level->default_passing_score)->toBeNull();
});

test('foreign owners cannot manage levels and used organizer levels archive then restore through canonical actions', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $other = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $competition = reusableLevelCompetition($owner);
    $level = CompetitionLevel::create(['name' => 'مستوى مستخدم', 'memorization_amount' => 'عشرة أجزاء', 'type' => 'organizer', 'created_by' => $owner->id, 'status' => 'active']);
    CompetitionLevelAssignment::create(['competition_id' => $competition->id, 'competition_level_id' => $level->id, 'min_age' => 10, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50]);
    CompetitionBranch::create(['competition_id' => $competition->id, 'competition_level_id' => $level->id, 'name' => $level->name, 'memorization_amount' => $level->memorization_amount, 'min_age' => 10, 'max_age' => 18, 'total_score' => 100, 'passing_score' => 50]);

    $this->actingAs($other)->get(route('competition-branches.edit', $level))->assertForbidden();
    $this->delete(route('competition-branches.destroy', $level))->assertForbidden();

    $this->actingAs($owner)->delete(route('competition-branches.destroy', $level))->assertRedirect();
    expect($level->fresh()->status)->toBe('archived')
        ->and(CompetitionBranch::where('competition_level_id', $level->id)->exists())->toBeTrue();
    $this->post(route('competition-branches.restore', $level))->assertRedirect();
    expect($level->fresh()->status)->toBe('active');
});

test('legacy competition levels URL redirects to canonical reusable levels page', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);

    $this->actingAs($owner)->get('/competition-levels')
        ->assertRedirect(route('competition-branches.index'));
});

test('organizer can create a reusable level from a competition and link it to multiple competitions', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $first = reusableLevelCompetition($owner);
    $second = reusableLevelCompetition($owner);

    $this->actingAs($owner)->get(route('competition-branches.create', ['competition_id' => $first->id]))
        ->assertOk()
        ->assertSee('المسابقة الحالية')
        ->assertSee('name="competition_ids[]" value="'.$first->id.'" checked', false);

    $payload = reusableLevelPayload([
        'competition_ids' => [$first->id, $second->id],
        'current_competition_id' => $first->id,
    ]);
    $this->post(route('competition-branches.store'), $payload)
        ->assertRedirect(route('competitions.show', $first->id));

    $level = CompetitionLevel::query()->where('name', 'مستوى مستقل')->firstOrFail();
    expect($level->competitions()->pluck('competitions.id')->sort()->values()->all())
        ->toBe(collect([$first->id, $second->id])->sort()->values()->all())
        ->and(CompetitionBranch::query()->where('competition_level_id', $level->id)->count())->toBe(2);

    $this->get(route('competition-branches.edit', $level))
        ->assertOk()
        ->assertSee('المسابقات المرتبطة بهذا المستوى')
        ->assertSee('name="competition_ids[]" value="'.$second->id.'" checked', false);

    $payload['competition_ids'] = [$second->id];
    $payload['current_competition_id'] = null;
    $this->put(route('competition-branches.update', $level), $payload)
        ->assertRedirect(route('competition-branches.index'));

    expect($level->fresh()->competitions()->pluck('competitions.id')->all())->toBe([$second->id])
        ->and(CompetitionBranch::query()->where('competition_id', $first->id)->where('competition_level_id', $level->id)->exists())->toBeFalse()
        ->and(CompetitionBranch::query()->where('competition_id', $second->id)->where('competition_level_id', $level->id)->exists())->toBeTrue();
});

test('removing a level competition is rejected when its compatibility branch has registrations', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $competition = reusableLevelCompetition($owner);
    $level = CompetitionLevel::create([
        'name' => 'مستوى محفوظ', 'memorization_amount' => 'خمسة أجزاء', 'type' => 'organizer', 'created_by' => $owner->id,
        'status' => 'active', 'default_min_age' => 8, 'default_max_age' => 15, 'default_total_score' => 100, 'default_passing_score' => 60,
    ]);
    $branch = CompetitionBranch::create([
        'competition_id' => $competition->id, 'competition_level_id' => $level->id, 'name' => $level->name,
        'memorization_amount' => $level->memorization_amount, 'min_age' => 8, 'max_age' => 15, 'total_score' => 100, 'passing_score' => 60,
    ]);
    CompetitionLevelAssignment::create(['competition_id' => $competition->id, 'competition_level_id' => $level->id, 'min_age' => 8, 'max_age' => 15, 'total_score' => 100, 'passing_score' => 60]);
    $student = Student::create([
        'full_name' => 'Synthetic Level Student', 'birth_date' => '2012-01-01', 'gender' => 'male', 'phone' => '01000000000',
        'parent_phone' => '01000000001', 'address' => 'Test', 'city' => 'Test', 'center_name' => 'Test',
    ]);
    Registration::create([
        'competition_id' => $competition->id, 'branch_id' => $branch->id, 'student_id' => $student->id,
        'status' => 'approved', 'registered_at' => now(),
    ]);

    $this->actingAs($owner)->from(route('competition-branches.edit', $level))
        ->put(route('competition-branches.update', $level), reusableLevelPayload([
            'competition_ids' => [], 'name' => $level->name, 'description' => null,
            'memorization_amount' => $level->memorization_amount,
        ]))
        ->assertRedirect()
        ->assertSessionHasErrors('competition_ids');

    expect($level->fresh()->assignments()->where('competition_id', $competition->id)->exists())->toBeTrue()
        ->and($branch->fresh())->not->toBeNull()
        ->and($branch->registrations()->count())->toBe(1);
});

test('organizer cannot link a reusable level to a competition they do not control', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $other = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $foreignCompetition = reusableLevelCompetition($other);
    $payload = reusableLevelPayload(['competition_ids' => [$foreignCompetition->id]]);

    $this->actingAs($owner)->from(route('competition-branches.create'))
        ->post(route('competition-branches.store'), $payload)
        ->assertRedirect()
        ->assertSessionHasErrors('competition_ids');

    expect(CompetitionLevel::query()->where('name', 'مستوى مستقل')->exists())->toBeFalse()
        ->and(CompetitionBranch::query()->where('competition_id', $foreignCompetition->id)->exists())->toBeFalse();
});

test('competition detail opens multi-level selection with owned defaults and reusable levels only', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $other = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $competition = reusableLevelCompetition($owner);
    $defaultLevel = CompetitionLevel::create([
        'name' => 'مستوى افتراضي للمنظم', 'memorization_amount' => 'خمسة أجزاء', 'type' => 'organizer',
        'created_by' => $owner->id, 'default_key' => 'five_parts', 'status' => 'active',
        'default_min_age' => 7, 'default_max_age' => 15, 'default_total_score' => 100, 'default_passing_score' => 60,
    ]);
    $customLevel = CompetitionLevel::create([
        'name' => 'مستوى أنشأه المنظم', 'memorization_amount' => 'ثمانية أجزاء', 'description' => 'وصف المستوى',
        'type' => 'organizer', 'created_by' => $owner->id, 'status' => 'active',
    ]);
    CompetitionLevel::create([
        'name' => 'مستوى منظم آخر', 'memorization_amount' => 'جزء عم', 'type' => 'organizer',
        'created_by' => $other->id, 'status' => 'active',
    ]);

    $this->actingAs($owner)->get(route('competitions.show', $competition))
        ->assertOk()
        ->assertSee('إضافة مستوى')
        ->assertDontSee('إضافة مستوى جديد');
    $this->get(route('competitions.levels.add-existing', $competition))
        ->assertOk()
        ->assertSee('إضافة مستويات للمسابقة')
        ->assertSee('مستوى افتراضي للمنظم')
        ->assertSee('مستوى أنشأه المنظم')
        ->assertSee('name="competition_level_ids[]"', false)
        ->assertSee('المحدد: 0')
        ->assertSee('disabled>ربط المستويات المحددة', false)
        ->assertSee(route('competition-branches.create', ['competition_id' => $competition->id]), false)
        ->assertDontSee('مستوى منظم آخر');

    expect($defaultLevel->fresh()->assignments)->toBeEmpty()
        ->and($customLevel->fresh()->assignments)->toBeEmpty();
});

test('organizer can attach multiple owned levels without duplication and reuse a level across competitions', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $first = reusableLevelCompetition($owner);
    $second = reusableLevelCompetition($owner);
    $alreadyLinked = CompetitionLevel::create([
        'name' => 'مستوى مرتبط مسبقاً', 'memorization_amount' => 'ثلاثة أجزاء', 'type' => 'organizer',
        'created_by' => $owner->id, 'status' => 'active', 'default_min_age' => 8, 'default_max_age' => 16,
        'default_total_score' => 100, 'default_passing_score' => 60,
    ]);
    $newDefault = CompetitionLevel::create([
        'name' => 'مستوى افتراضي جديد', 'memorization_amount' => 'خمسة أجزاء', 'type' => 'organizer',
        'created_by' => $owner->id, 'status' => 'active', 'default_key' => 'five_parts',
        'default_min_age' => 7, 'default_max_age' => 15, 'default_total_score' => 100, 'default_passing_score' => 60,
    ]);
    $custom = CompetitionLevel::create([
        'name' => 'مستوى خاص بلا قيم افتراضية', 'memorization_amount' => 'سبعة أجزاء', 'type' => 'organizer',
        'created_by' => $owner->id, 'status' => 'active',
    ]);
    $originalBranch = CompetitionBranch::create([
        'competition_id' => $first->id, 'competition_level_id' => $alreadyLinked->id, 'name' => $alreadyLinked->name,
        'memorization_amount' => $alreadyLinked->memorization_amount, 'min_age' => 8, 'max_age' => 16, 'total_score' => 100, 'passing_score' => 60,
    ]);
    CompetitionLevelAssignment::create([
        'competition_id' => $first->id, 'competition_level_id' => $alreadyLinked->id,
        'min_age' => 8, 'max_age' => 16, 'total_score' => 100, 'passing_score' => 60,
    ]);

    $response = $this->actingAs($owner)->post(route('competitions.levels.attach', $first), [
        'competition_level_ids' => [$alreadyLinked->id, $newDefault->id, $custom->id],
    ]);
    $response->assertRedirect(route('competitions.show', $first))->assertSessionHas('status');

    expect(CompetitionLevelAssignment::where('competition_id', $first->id)->count())->toBe(3)
        ->and(CompetitionBranch::where('competition_id', $first->id)->count())->toBe(3)
        ->and($originalBranch->fresh())->not->toBeNull()
        ->and($custom->fresh()->only(['name', 'default_min_age', 'default_total_score']))->toMatchArray([
            'name' => 'مستوى خاص بلا قيم افتراضية', 'default_min_age' => null, 'default_total_score' => null,
        ]);

    $this->post(route('competitions.levels.attach', $first), ['competition_level_ids' => [$newDefault->id]])
        ->assertRedirect(route('competitions.show', $first));
    expect(CompetitionLevelAssignment::where('competition_id', $first->id)->where('competition_level_id', $newDefault->id)->count())->toBe(1)
        ->and(CompetitionBranch::where('competition_id', $first->id)->where('competition_level_id', $newDefault->id)->count())->toBe(1);

    $this->post(route('competitions.levels.attach', $second), ['competition_level_ids' => [$newDefault->id]])
        ->assertRedirect(route('competitions.show', $second));
    expect(CompetitionLevelAssignment::where('competition_level_id', $newDefault->id)->count())->toBe(2)
        ->and(CompetitionBranch::where('competition_level_id', $newDefault->id)->count())->toBe(2);
});

test('selection endpoint rejects foreign levels and requires at least one selection', function () {
    $owner = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $other = User::factory()->create(['role' => 'User', 'status' => 'active']);
    $competition = reusableLevelCompetition($owner);
    $foreignLevel = CompetitionLevel::create([
        'name' => 'مستوى خاص بمنظم آخر', 'memorization_amount' => 'جزءان', 'type' => 'organizer',
        'created_by' => $other->id, 'status' => 'active',
    ]);

    $this->actingAs($owner)->from(route('competitions.levels.add-existing', $competition))
        ->post(route('competitions.levels.attach', $competition), ['competition_level_ids' => [$foreignLevel->id]])
        ->assertRedirect()->assertSessionHasErrors('competition_level_ids');
    $this->post(route('competitions.levels.attach', $competition), ['competition_level_ids' => []])
        ->assertRedirect()->assertSessionHasErrors('competition_level_ids');

    expect(CompetitionLevelAssignment::where('competition_id', $competition->id)->exists())->toBeFalse()
        ->and(CompetitionBranch::where('competition_id', $competition->id)->exists())->toBeFalse();
});
