<?php

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectManager;
use App\Models\User;
use Illuminate\Support\Carbon;

function createReminderProject(ProjectManager $manager, string $name, string $status, string $startDate): Project
{
    $client = Client::create(['name' => $name, 'type' => 'individual']);

    return Project::create([
        'project_name' => $name,
        'project_manager_id' => $manager->id,
        'client_id' => $client->id,
        'batch' => 1,
        'total_project' => 0,
        'payment_type' => 'lunas',
        'status' => $status,
        'start_date' => $startDate,
    ]);
}

beforeEach(function () {
    Carbon::setTestNow('2026-07-24 10:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('dashboard reminds about on progress projects older than one month', function () {
    $user = User::factory()->create();
    $manager = ProjectManager::create(['name' => 'PM Reminder']);

    createReminderProject($manager, 'Proyek Terlambat', 'on-progress', '2026-06-23');
    createReminderProject($manager, 'Proyek Tepat Sebulan', 'on-progress', '2026-06-24');
    createReminderProject($manager, 'Proyek Selesai Lama', 'selesai', '2026-05-01');

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('1 proyek On Progress lebih dari 1 bulan');
    $response->assertSee('Proyek Terlambat');
    $response->assertViewHas('progressReminders', function ($projects) {
        return $projects->count() === 1
            && $projects->first()->project_name === 'Proyek Terlambat';
    });
});

test('project list marks projects that need a progress reminder', function () {
    $user = User::factory()->create([
        'permissions' => ['projects.view'],
    ]);
    $manager = ProjectManager::create(['name' => 'PM Reminder']);

    createReminderProject($manager, 'Proyek Perlu Dicek', 'on-progress', '2026-06-01');

    $response = $this->actingAs($user)->get(route('projects.index'));

    $response->assertOk();
    $response->assertSee('1 proyek masih On Progress lebih dari 1 bulan');
    $response->assertSee('Reminder: 53 hari berjalan');
});
