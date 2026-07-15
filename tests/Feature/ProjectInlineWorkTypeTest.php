<?php

use App\Models\ProjectManager;
use App\Models\User;
use App\Models\WorkType;

test('a new work type can be created while creating a project', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'permissions' => ['projects.create'],
    ]);
    $manager = ProjectManager::create(['name' => 'PM Inline Work Type']);

    $response = $this->actingAs($user)->post(route('projects.store'), [
        'client_name' => 'Client Inline Work Type',
        'project_manager_id' => $manager->id,
        'bulan' => 'Juli',
        'tahun' => 2026,
        'payment_type' => 'cicil',
        'start_date' => '2026-07-15',
        'new_work_type_name' => 'Kanopi Kaca',
        'new_work_type_category' => 'Kaca',
    ]);

    $response->assertRedirect(route('projects.index'));

    $workType = WorkType::where('name', 'Kanopi Kaca')->firstOrFail();
    expect($workType->category)->toBe('Kaca');
    expect($workType->projects()->where('project_name', 'Client Inline Work Type')->exists())->toBeTrue();
});

test('an existing work type name is reused instead of duplicated', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'permissions' => ['projects.create'],
    ]);
    $manager = ProjectManager::create(['name' => 'PM Existing Work Type']);
    $workType = WorkType::create(['name' => 'Railing Tangga', 'category' => 'Besi']);

    $this->actingAs($user)->post(route('projects.store'), [
        'client_name' => 'Client Existing Work Type',
        'project_manager_id' => $manager->id,
        'bulan' => 'Juli',
        'tahun' => 2026,
        'payment_type' => 'cicil',
        'start_date' => '2026-07-15',
        'new_work_type_name' => 'railing tangga',
    ])->assertRedirect(route('projects.index'));

    expect(WorkType::count())->toBe(1);
    expect($workType->projects()->where('project_name', 'Client Existing Work Type')->exists())->toBeTrue();
});
