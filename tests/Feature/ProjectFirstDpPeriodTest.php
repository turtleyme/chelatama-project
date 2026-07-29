<?php

use App\Models\Client;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectManager;

function projectForDpPeriod(string $startDate = '2026-07-24'): Project
{
    $manager = ProjectManager::create(['name' => 'PM Periode DP']);
    $client = Client::create(['name' => 'Client Periode DP', 'type' => 'individual']);

    return Project::create([
        'project_name' => $client->name,
        'project_manager_id' => $manager->id,
        'client_id' => $client->id,
        'bulan' => 'Juli',
        'tahun' => 2026,
        'batch' => 1,
        'total_project' => 1000000,
        'payment_type' => 'cicil',
        'status' => 'on-progress',
        'start_date' => $startDate,
    ]);
}

test('project period follows its earliest dp date', function () {
    $project = projectForDpPeriod();

    Payment::create([
        'project_id' => $project->id,
        'payment_stage' => 'dp',
        'amount' => 200000,
        'payment_date' => '2026-06-18',
    ]);

    $project->syncPeriodFromFirstDp();
    $project->refresh();

    expect($project->bulan)->toBe('Juni')
        ->and($project->tahun)->toBe(2026)
        ->and($project->start_date->toDateString())->toBe('2026-06-18');
});

test('later dp does not replace the first dp project period', function () {
    $project = projectForDpPeriod();

    Payment::create([
        'project_id' => $project->id,
        'payment_stage' => 'dp',
        'amount' => 100000,
        'payment_date' => '2026-06-05',
    ]);
    Payment::create([
        'project_id' => $project->id,
        'payment_stage' => 'dp',
        'amount' => 100000,
        'payment_date' => '2026-07-10',
    ]);

    $project->syncPeriodFromFirstDp();
    $project->refresh();

    expect($project->bulan)->toBe('Juni')
        ->and($project->start_date->toDateString())->toBe('2026-06-05');
});
