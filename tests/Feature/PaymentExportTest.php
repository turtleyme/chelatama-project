<?php

use App\Models\Client;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectManager;
use App\Models\User;

function createPaymentExportProject(string $name, ProjectManager $manager, float $total, float $paid): Project
{
    $client = Client::create([
        'name' => $name,
        'type' => 'individual',
    ]);

    $project = Project::create([
        'project_name' => $name,
        'project_manager_id' => $manager->id,
        'client_id' => $client->id,
        'batch' => 1,
        'jenis_pekerjaan' => 'Instalasi',
        'total_project' => $total,
        'payment_type' => 'cicil',
        'status' => $paid >= $total ? 'selesai' : ($paid > 0 ? 'on-progress' : 'planning'),
        'start_date' => '2026-06-01',
        'end_date' => $paid >= $total ? '2026-06-15' : null,
    ]);

    if ($paid > 0) {
        Payment::create([
            'project_id' => $project->id,
            'payment_stage' => $paid >= $total ? 'pelunasan' : 'progress',
            'payment_destination' => 'BCA',
            'amount' => $paid,
            'payment_date' => '2026-06-15',
        ]);
    }

    return $project;
}

function createPaymentExportUser(): User
{
    return User::factory()->create([
        'role' => User::ROLE_STAFF,
        'permissions' => ['payments.view'],
    ]);
}

test('payment csv exports only projects with outstanding when filtered', function () {
    $user = createPaymentExportUser();
    $manager = ProjectManager::create(['name' => 'Budi Project Manager']);

    createPaymentExportProject('Client Belum Bayar', $manager, 1000000, 0);
    createPaymentExportProject('Client Bayar Sebagian', $manager, 1000000, 400000);
    createPaymentExportProject('Client Lunas', $manager, 1000000, 1000000);

    $response = $this->actingAs($user)->get(route('payments.csv', [
        'payment_status' => 'outstanding',
        'project_manager_id' => $manager->id,
    ]));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $content = $response->streamedContent();
    expect($content)
        ->toContain('Client Belum Bayar')
        ->toContain('Client Bayar Sebagian')
        ->toContain('600000')
        ->not->toContain('Client Lunas');
});

test('payment pdf uses active outstanding filter', function () {
    $user = createPaymentExportUser();
    $manager = ProjectManager::create(['name' => 'Sari Project Manager']);

    createPaymentExportProject('Client Outstanding PDF', $manager, 1500000, 500000);
    createPaymentExportProject('Client Lunas PDF', $manager, 1500000, 1500000);

    $response = $this->actingAs($user)->get(route('payments.pdf', [
        'payment_status' => 'outstanding',
        'project_manager_id' => $manager->id,
    ]));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
    expect($response->getContent())
        ->toContain('Laporan Pembayaran dan Outstanding Proyek')
        ->toContain('Client Outstanding PDF')
        ->not->toContain('Client Lunas PDF');
});
