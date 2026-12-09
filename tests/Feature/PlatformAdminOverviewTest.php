<?php

use App\Models\Competition;
use App\Models\User;

it('shows platform-wide counts and recent users to platform administrators', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    $organizer = User::factory()->create(['role' => 'User']);
    Competition::create(['title' => 'Admin overview competition', 'competition_number' => 1, 'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(), 'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3), 'location' => 'Center', 'status' => 'Draft', 'created_by' => $organizer->id, 'publication_scope' => 'unlisted']);
    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('إجمالي الحسابات')->assertSee('أحدث الحسابات')->assertSee('أحدث المسابقات')->assertSee('Admin overview competition');
});

it('provides read-only filtered competition monitoring to administrators only', function () {
    $admin = User::factory()->create(['role' => 'Platform Admin']);
    $organizer = User::factory()->create(['role' => 'User']);
    $competition = Competition::create(['title' => 'Monitoring case', 'competition_number' => 1, 'registration_start_date' => now()->subDay(), 'registration_end_date' => now()->addDay(), 'exam_start_date' => now()->addDays(2), 'exam_end_date' => now()->addDays(3), 'location' => 'Center', 'status' => 'Draft', 'created_by' => $organizer->id, 'publication_scope' => 'unlisted']);
    $this->actingAs($admin)->get(route('platform-admin.competitions.index', ['organizer' => $organizer->id, 'status' => 'Draft']))->assertOk()->assertSee('Monitoring case');
    $this->get(route('platform-admin.competitions.show', $competition))->assertOk()->assertSee('ملخص للقراءة فقط');
    $regular = User::factory()->create(['role' => 'User']);
    $this->actingAs($regular)->get(route('platform-admin.competitions.index'))->assertForbidden();
    $this->actingAs($regular)->get(route('platform-admin.competitions.show', $competition))->assertForbidden();
});
