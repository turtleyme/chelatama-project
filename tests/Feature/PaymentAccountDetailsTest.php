<?php

use App\Models\Client;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Project;
use App\Models\ProjectManager;
use App\Models\User;

function createPaymentCreator(): User
{
    return User::factory()->create([
        'role' => User::ROLE_STAFF,
        'permissions' => ['payments.create', 'projects.view'],
    ]);
}

function createPayableProject(): Project
{
    $manager = ProjectManager::create(['name' => 'PM Test']);
    $client = Client::create(['name' => 'Client Test', 'type' => 'individual']);

    return Project::create([
        'project_name' => 'Client Test',
        'project_manager_id' => $manager->id,
        'client_id' => $client->id,
        'batch' => 1,
        'bulan' => 'Januari',
        'total_project' => 1000000,
        'payment_type' => 'cicil',
        'status' => 'planning',
        'start_date' => now()->toDateString(),
    ]);
}

test('payment stores account name and account number', function () {
    $user = createPaymentCreator();
    $project = createPayableProject();

    $response = $this->actingAs($user)->post(route('projects.payments.store', $project), [
        'payment_stage' => 'progress',
        'payment_destination' => 'BCA',
        'account_name' => 'PT Chelatama Perkasa',
        'account_number' => '1234567890',
        'amount' => 250000,
        'payment_date' => '2026-01-15',
    ]);

    $response->assertRedirect();

    $payment = Payment::first();
    expect($payment->account_name)->toBe('PT Chelatama Perkasa');
    expect($payment->account_number)->toBe('1234567890');
});

test('payment can use a saved payment account dropdown', function () {
    $user = createPaymentCreator();
    $project = createPayableProject();
    $account = PaymentAccount::create([
        'label' => 'BCA Utama',
        'payment_destination' => 'BCA',
        'account_name' => 'PT Chelatama Perkasa',
        'account_number' => '99887766',
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->post(route('projects.payments.store', $project), [
        'payment_stage' => 'dp',
        'payment_account_id' => $account->id,
        'amount' => 500000,
        'payment_date' => '2026-01-10',
    ]);

    $response->assertRedirect();

    $payment = Payment::first();
    expect($payment->payment_destination)->toBe('BCA');
    expect($payment->account_name)->toBe('PT Chelatama Perkasa');
    expect($payment->account_number)->toBe('99887766');
});

test('outstanding below five thousand is treated as paid off', function () {
    $project = createPayableProject();
    Payment::create([
        'project_id' => $project->id,
        'payment_stage' => 'progress',
        'payment_destination' => 'BCA',
        'amount' => 997000,
        'payment_date' => '2026-01-15',
    ]);

    $project->syncPaymentStatus();

    expect($project->fresh()->outstanding_balance)->toBe(0.0)
        ->and($project->fresh()->status)->toBe('selesai');
});

test('outstanding of exactly five thousand is still counted', function () {
    $project = createPayableProject();
    Payment::create([
        'project_id' => $project->id,
        'payment_stage' => 'progress',
        'payment_destination' => 'BCA',
        'amount' => 995000,
        'payment_date' => '2026-01-15',
    ]);

    $project->syncPaymentStatus();

    expect($project->fresh()->outstanding_balance)->toBe(5000.0)
        ->and($project->fresh()->status)->toBe('on-progress');
});

test('payment requires a project total before it can be stored', function () {
    $user = createPaymentCreator();
    $project = createPayableProject();
    $project->update(['total_project' => 0]);

    $response = $this->actingAs($user)->post(route('projects.payments.store', $project), [
        'payment_stage' => 'dp',
        'payment_destination' => 'BCA',
        'amount' => 250000,
        'payment_date' => '2026-01-15',
    ]);

    $response->assertSessionHasErrors('revised_total_project');
    expect(Payment::count())->toBe(0);
});

test('payment cannot make the paid amount exceed the project total', function () {
    $user = createPaymentCreator();
    $project = createPayableProject();

    $response = $this->actingAs($user)->post(route('projects.payments.store', $project), [
        'payment_stage' => 'pelunasan',
        'payment_destination' => 'BCA',
        'amount' => 1000001,
        'payment_date' => '2026-01-15',
    ]);

    $response->assertSessionHasErrors('amount');
    expect(Payment::count())->toBe(0);
});
