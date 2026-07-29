<?php

use App\Models\Client;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectManager;
use App\Models\ProjectMonthlyCapital;
use App\Models\User;

function createReportViewer(): User
{
    return User::factory()->create([
        'role' => User::ROLE_STAFF,
        'permissions' => ['reports.view'],
    ]);
}

function createReportExporter(): User
{
    return User::factory()->create([
        'role' => User::ROLE_STAFF,
        'permissions' => ['reports.export'],
    ]);
}

function createMonthlyReportProject(string $clientName, string $month, string $startDate, ?string $endDate, ProjectManager $manager, ?string $quotationNumber = null): Project
{
    $client = Client::create([
        'name' => $clientName,
        'type' => 'individual',
    ]);

    return Project::create([
        'no_penawaran' => $quotationNumber,
        'project_name' => $clientName,
        'project_manager_id' => $manager->id,
        'client_id' => $client->id,
        'batch' => 1,
        'bulan' => $month,
        'total_project' => 100000,
        'payment_type' => 'lunas',
        'status' => $endDate ? 'selesai' : 'on-progress',
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);
}

test('monthly report uses project month before payment dates', function () {
    $user = createReportViewer();
    $manager = ProjectManager::create(['name' => 'Mas Anas']);

    $januaryProject = createMonthlyReportProject('Widia', 'JANUARI', '2026-01-24', '2026-02-12', $manager);
    Payment::create([
        'project_id' => $januaryProject->id,
        'payment_stage' => 'pelunasan',
        'payment_destination' => 'BCA',
        'amount' => 100000,
        'payment_date' => '2026-02-12',
    ]);

    createMonthlyReportProject('Eling', 'FEBRUARI', '2026-02-21', '2026-02-28', $manager);

    $response = $this->actingAs($user)->get(route('reports.monthly', [
        'month' => '2026-02',
        'project_manager_id' => $manager->id,
    ]));

    $response->assertOk();
    $response->assertSee('Eling');
    $response->assertDontSee('Widia');
});

test('monthly report can show projects across multiple months', function () {
    $user = createReportViewer();
    $manager = ProjectManager::create(['name' => 'Mas Anas']);

    createMonthlyReportProject('Client Januari', 'Januari', '2026-01-10', null, $manager);
    createMonthlyReportProject('Client Juni', 'Juni', '2026-06-10', null, $manager);
    createMonthlyReportProject('Client Juli', 'Juli', '2026-07-10', null, $manager);

    $response = $this->actingAs($user)->get(route('reports.monthly', [
        'start_month' => '2026-01',
        'end_month' => '2026-06',
        'project_manager_id' => $manager->id,
    ]));

    $response->assertOk();
    $response->assertSee('Client Januari');
    $response->assertSee('Client Juni');
    $response->assertDontSee('Client Juli');
});

test('monthly report keeps the same month in different years separate', function () {
    $user = createReportViewer();
    $manager = ProjectManager::create(['name' => 'Mas Anas']);

    createMonthlyReportProject('Client Juni 2025', 'Juni', '2025-06-10', null, $manager)
        ->update(['tahun' => 2025]);
    createMonthlyReportProject('Client Juni 2026', 'Juni', '2026-06-10', null, $manager)
        ->update(['tahun' => 2026]);

    $this->actingAs($user)->get(route('reports.monthly', [
        'month' => '2025-06',
    ]))
        ->assertOk()
        ->assertSee('Client Juni 2025')
        ->assertDontSee('Client Juni 2026');

    $this->actingAs($user)->get(route('reports.monthly', [
        'month' => '2026-06',
    ]))
        ->assertOk()
        ->assertSee('Client Juni 2026')
        ->assertDontSee('Client Juni 2025');
});

test('monthly report pdf separates project tables by month', function () {
    $user = createReportExporter();
    $manager = ProjectManager::create(['name' => 'Mas Anas']);

    createMonthlyReportProject('Client Januari', 'Januari', '2026-01-10', null, $manager, '001/CT/PEN/I/2026');
    createMonthlyReportProject('Client Juni', 'Juni', '2026-06-10', null, $manager);

    $response = $this->actingAs($user)->get(route('reports.monthly.pdf', [
        'start_month' => '2026-01',
        'end_month' => '2026-06',
        'project_manager_id' => $manager->id,
    ]));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
    expect($response->getContent())
        ->toContain('Januari 2026')
        ->toContain('Juni 2026')
        ->toContain('No Penawaran')
        ->toContain('001/CT/PEN/I/2026')
        ->toContain('Client Januari')
        ->toContain('Client Juni');
});

test('monthly report pdf separates project tables by project manager', function () {
    $user = createReportExporter();
    $firstManager = ProjectManager::create(['name' => 'PM Alpha']);
    $secondManager = ProjectManager::create(['name' => 'PM Beta']);

    createMonthlyReportProject('Client Alpha', 'Juni', '2026-06-10', null, $firstManager);
    createMonthlyReportProject('Client Beta', 'Juni', '2026-06-11', null, $secondManager);

    $response = $this->actingAs($user)->get(route('reports.monthly.pdf', [
        'month' => '2026-06',
        'project_manager_ids' => [$firstManager->id, $secondManager->id],
    ]));

    $response->assertOk();
    expect($response->getContent())
        ->toContain('PM: PM Alpha')
        ->toContain('PM: PM Beta')
        ->toContain('Client Alpha')
        ->toContain('Client Beta');

    preg_match_all('/\/Type \/Page\b/', $response->getContent(), $pageMatches);
    expect(count($pageMatches[0]))->toBeGreaterThanOrEqual(3);
});

test('monthly report can filter two project managers including their capital', function () {
    $user = createReportViewer();
    $firstManager = ProjectManager::create(['name' => 'PM Satu']);
    $secondManager = ProjectManager::create(['name' => 'PM Dua']);
    $otherManager = ProjectManager::create(['name' => 'PM Lain']);

    $firstProject = createMonthlyReportProject('Client Satu', 'Juni', '2026-06-10', null, $firstManager);
    createMonthlyReportProject('Client Dua', 'Juni', '2026-06-11', null, $secondManager);
    createMonthlyReportProject('Client Lain', 'Juni', '2026-06-12', null, $otherManager);

    ProjectMonthlyCapital::create([
        'project_manager_id' => $firstManager->id,
        'bulan' => 'Juni',
        'tahun' => 2026,
        'amount' => 25000,
    ]);
    ProjectMonthlyCapital::create([
        'project_manager_id' => $secondManager->id,
        'bulan' => 'Juni',
        'tahun' => 2026,
        'amount' => 35000,
    ]);

    $response = $this->actingAs($user)->get(route('reports.monthly', [
        'month' => '2026-06',
        'project_manager_ids' => [$firstManager->id, $secondManager->id],
    ]));

    $response->assertOk();
    $response->assertSee('Client Satu');
    $response->assertSee('Client Dua');
    $response->assertDontSee('Client Lain');
    $response->assertViewHas('totalCapital', 60000.0);
    $response->assertViewHas('totalProfit', 140000.0);

    $firstProject->update(['total_project' => 150000]);

    $this->actingAs($user)->get(route('reports.monthly', [
        'month' => '2026-06',
        'project_manager_ids' => [$firstManager->id, $secondManager->id],
    ]))->assertOk()->assertViewHas('totalProfit', 190000.0);
});
