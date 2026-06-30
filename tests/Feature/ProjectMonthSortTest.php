<?php

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectManager;
use App\Models\User;

function createSortableProject(string $clientName, string $month, ProjectManager $manager): Project
{
    $client = Client::create([
        'name' => $clientName,
        'type' => 'individual',
    ]);

    return Project::create([
        'project_name' => $clientName,
        'project_manager_id' => $manager->id,
        'client_id' => $client->id,
        'batch' => 1,
        'bulan' => $month,
        'total_project' => 0,
        'payment_type' => 'lunas',
        'status' => 'planning',
        'start_date' => now()->toDateString(),
    ]);
}

function createProjectViewer(): User
{
    return User::factory()->create([
        'role' => User::ROLE_STAFF,
        'permissions' => ['projects.view'],
    ]);
}

test('project list can be sorted by month from january to december', function () {
    $user = createProjectViewer();
    $manager = ProjectManager::create(['name' => 'PM Test']);

    createSortableProject('Client Desember', 'Desember', $manager);
    createSortableProject('Client Februari', 'Februari', $manager);
    createSortableProject('Client Maret', 'Maret', $manager);

    $response = $this->actingAs($user)->get(route('projects.index', ['sort' => 'bulan_asc']));

    $response->assertOk();
    $response->assertSeeInOrder(['Client Februari', 'Client Maret', 'Client Desember']);
});

test('project list can be sorted by month from december to january', function () {
    $user = createProjectViewer();
    $manager = ProjectManager::create(['name' => 'PM Test']);

    createSortableProject('Client Februari', 'Februari', $manager);
    createSortableProject('Client Desember', 'Desember', $manager);
    createSortableProject('Client Maret', 'Maret', $manager);

    $response = $this->actingAs($user)->get(route('projects.index', ['sort' => 'bulan_desc']));

    $response->assertOk();
    $response->assertSeeInOrder(['Client Desember', 'Client Maret', 'Client Februari']);
});

test('project list can be filtered to one month', function () {
    $user = createProjectViewer();
    $manager = ProjectManager::create(['name' => 'PM Test']);

    createSortableProject('Client Februari', 'Februari', $manager);
    createSortableProject('Client Maret', 'Maret', $manager);

    $response = $this->actingAs($user)->get(route('projects.index', ['bulan' => 'Februari']));

    $response->assertOk();
    $response->assertSee('Client Februari');
    $response->assertDontSee('Client Maret');
});
