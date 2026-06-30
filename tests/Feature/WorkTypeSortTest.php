<?php

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectManager;
use App\Models\User;
use App\Models\WorkType;

function createWorkTypeManager(): User
{
    return User::factory()->create([
        'role' => User::ROLE_STAFF,
        'permissions' => ['work_types.manage'],
    ]);
}

test('work type list is grouped by category', function () {
    $user = createWorkTypeManager();

    WorkType::create(['name' => 'Pekerjaan Sipil', 'category' => 'Sipil', 'unit' => 'm2']);
    WorkType::create(['name' => 'Instalasi CCTV', 'category' => 'Elektrikal', 'unit' => 'titik']);
    WorkType::create(['name' => 'Desain Interior', 'category' => 'Interior', 'unit' => 'paket']);

    $response = $this->actingAs($user)->get(route('work-types.index'));

    $response->assertOk();
    $response->assertSeeInOrder(['Elektrikal', 'Instalasi CCTV', 'Interior', 'Desain Interior', 'Sipil', 'Pekerjaan Sipil']);
});

test('work type list can be sorted by unit', function () {
    $user = createWorkTypeManager();

    WorkType::create(['name' => 'Satuan Titik', 'category' => 'Elektrikal', 'unit' => 'titik']);
    WorkType::create(['name' => 'Satuan Meter', 'category' => 'Elektrikal', 'unit' => 'm2']);
    WorkType::create(['name' => 'Satuan Paket', 'category' => 'Elektrikal', 'unit' => 'paket']);

    $response = $this->actingAs($user)->get(route('work-types.index', ['sort' => 'unit']));

    $response->assertOk();
    $response->assertSeeInOrder(['Satuan Meter', 'Satuan Paket', 'Satuan Titik']);
});

test('work type list can be sorted by most used', function () {
    $user = createWorkTypeManager();
    $manager = ProjectManager::create(['name' => 'PM Test']);
    $client = Client::create(['name' => 'Client Test', 'type' => 'individual']);
    $unused = WorkType::create(['name' => 'Belum Dipakai', 'category' => 'Umum']);
    $used = WorkType::create(['name' => 'Sering Dipakai', 'category' => 'Umum']);
    $project = Project::create([
        'project_name' => 'Client Test',
        'project_manager_id' => $manager->id,
        'client_id' => $client->id,
        'batch' => 1,
        'bulan' => 'Januari',
        'total_project' => 0,
        'payment_type' => 'lunas',
        'status' => 'planning',
        'start_date' => now()->toDateString(),
    ]);

    $project->workTypes()->attach($used);

    $response = $this->actingAs($user)->get(route('work-types.index', ['sort' => 'projects_high']));

    $response->assertOk();
    $response->assertSeeInOrder([$used->name, $unused->name]);
});

test('work type categories can be updated in bulk', function () {
    $user = createWorkTypeManager();
    $first = WorkType::create(['name' => 'Instalasi CCTV', 'category' => 'Elektrikal']);
    $second = WorkType::create(['name' => 'Penarikan Kabel', 'category' => 'Elektrikal']);
    $third = WorkType::create(['name' => 'Pengecatan', 'category' => 'Sipil']);

    $response = $this->actingAs($user)->patch(route('work-types.bulk-category'), [
        'work_type_ids' => [$first->id, $second->id],
        'category' => 'Low Voltage',
    ]);

    $response->assertRedirect();
    expect($first->fresh()->category)->toBe('Low Voltage');
    expect($second->fresh()->category)->toBe('Low Voltage');
    expect($third->fresh()->category)->toBe('Sipil');
});
