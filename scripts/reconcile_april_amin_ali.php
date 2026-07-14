<?php

use App\Models\Client;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$apply = in_array('--apply', $argv, true);
$pruneExtra = in_array('--prune-extra', $argv, true);
$csvPath = collect(array_slice($argv, 1))
    ->first(fn ($argument) => ! str_starts_with($argument, '--'))
    ?? 'C:/Users/chela/Downloads/REKAPAN PROYEK - APRIL 2026.csv';

if (! is_file($csvPath)) {
    fwrite(STDERR, "CSV tidak ditemukan: {$csvPath}\n");
    exit(1);
}

$headers = null;
$rows = [];

if (($handle = fopen($csvPath, 'r')) === false) {
    fwrite(STDERR, "CSV tidak bisa dibaca: {$csvPath}\n");
    exit(1);
}

while (($line = fgetcsv($handle)) !== false) {
    if ($headers === null) {
        $headers = array_map('normalize_header', $line);
        continue;
    }

    $line = array_pad($line, count($headers), null);
    $row = array_combine($headers, array_slice($line, 0, count($headers)));

    if (blank_row($row)) {
        continue;
    }

    $manager = canonical_manager_key($row['project_manager'] ?? '');
    $month = Str::lower(trim((string) ($row['bulan'] ?? '')));

    if ($month !== 'april' || $manager === '') {
        continue;
    }

    $rows[] = normalize_row($row, $manager);
}

fclose($handle);

$groups = collect($rows)->groupBy('manager_key');

echo "Mode: ".($apply ? 'APPLY' : 'DRY RUN').PHP_EOL;
echo "CSV: {$csvPath}".PHP_EOL.PHP_EOL;

foreach ($groups as $managerKey => $items) {
    printf(
        "CSV %s: %d proyek | total proyek Rp%s | uang masuk Rp%s | sisa Rp%s\n",
        manager_label($managerKey),
        $items->count(),
        money($items->sum('total_project')),
        money($items->sum('paid_total')),
        money($items->sum('outstanding'))
    );
}

echo PHP_EOL;

$result = ['created' => 0, 'updated' => 0, 'payments_replaced' => 0];

$work = function () use ($rows, &$result) {
    foreach ($rows as $row) {
        $manager = ProjectManager::firstOrCreateByNormalizedName($row['manager_name']);
        if ($manager->name !== $row['manager_name']) {
            $manager->forceFill(['name' => $row['manager_name']])->save();
        }
        $client = Client::firstOrCreate(
            ['name' => $row['client_name']],
            ['type' => 'individual']
        );

        $project = find_project($row, $manager);
        $exists = (bool) $project;

        $projectData = [
            'no_penawaran' => $row['no_penawaran'],
            'project_name' => $row['client_name'],
            'project_manager_id' => $manager->id,
            'client_id' => $client->id,
            'bulan' => 'April',
            'tahun' => 2026,
            'lokasi' => $row['lokasi'],
            'prefix' => $row['prefix'],
            'jenis_pekerjaan' => $row['jenis_pekerjaan'],
            'qty' => $row['qty'],
            'total_project' => $row['total_project'],
            'payment_type' => $row['outstanding'] > 0 ? 'cicil' : 'lunas',
            'start_date' => $row['start_date'],
            'end_date' => $row['status'] === 'selesai' ? $row['end_date'] : null,
            'status' => $row['status'],
        ];

        if ($exists) {
            $project->update($projectData);
            $result['updated']++;
        } else {
            $project = Project::create($projectData);
            $result['created']++;
        }

        $project->payments()->delete();
        foreach ($row['payments'] as $payment) {
            Payment::create([
                'project_id' => $project->id,
                'payment_stage' => $payment['stage'],
                'payment_destination' => $payment['destination'],
                'amount' => $payment['amount'],
                'payment_date' => $payment['date'],
                'note' => 'Rekonsiliasi CSV April 2026',
            ]);
            $result['payments_replaced']++;
        }

        $project->forceFill([
            'status' => $row['status'],
            'end_date' => $row['status'] === 'selesai' ? $row['end_date'] : null,
        ])->saveQuietly();
    }
};

if ($apply) {
    DB::transaction($work);
    if ($pruneExtra) {
        $deleted = prune_extra_projects($rows);
        echo "Data ekstra dihapus: {$deleted} proyek.".PHP_EOL;
    }
    echo "Perubahan diterapkan: {$result['created']} dibuat, {$result['updated']} diupdate, {$result['payments_replaced']} payment ditulis ulang.".PHP_EOL.PHP_EOL;
    print_database_summary($rows);
} else {
    try {
        DB::transaction(function () use ($work) {
            $work();
            throw new RuntimeException('__ROLLBACK_DRY_RUN__');
        });
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() !== '__ROLLBACK_DRY_RUN__') {
            throw $exception;
        }
    }

    echo "Dry-run selesai: {$result['created']} akan dibuat, {$result['updated']} akan diupdate, {$result['payments_replaced']} payment akan ditulis ulang.".PHP_EOL.PHP_EOL;
}

function normalize_header(string $value): string
{
    return Str::of($value)
        ->replace("\xEF\xBB\xBF", '')
        ->lower()
        ->replaceMatches('/[^a-z0-9]+/', '_')
        ->trim('_')
        ->toString();
}

function blank_row(array $row): bool
{
    return collect($row)->every(fn ($value) => trim((string) $value) === '');
}

function normalize_manager(string $name): string
{
    return ProjectManager::normalizeName($name);
}

function normalize_row(array $row, string $managerKey): array
{
    $payments = [];

    add_payment($payments, 'dp', $row['down_payment'] ?? null, $row['tanggal_dp'] ?? null, $row['transfer_by_1'] ?? null);
    add_payment($payments, 'progress', $row['progress_1'] ?? null, $row['tanggal_p1'] ?? null, $row['transfer_by_2'] ?? null);
    add_payment($payments, 'pelunasan', $row['pelunasan'] ?? null, $row['tanggal_pl'] ?? null, $row['transfer_by_3'] ?? null);

    $totalProject = parse_money($row['total_proyek'] ?? null) ?? 0;
    $paidTotal = parse_money($row['uang_masuk'] ?? null) ?? 0;
    $outstanding = parse_money($row['sisa'] ?? null) ?? 0;
    $status = resolve_status($row['status'] ?? null, $totalProject, $paidTotal, $outstanding);
    $dates = collect($payments)->pluck('date')->filter()->values();
    $paidOffDate = parse_date($row['tanggal_pl'] ?? null);
    $startDate = parse_date($row['tanggal_dp'] ?? null) ?? $dates->first() ?? $paidOffDate ?? '2026-04-01';

    return [
        'manager_key' => $managerKey,
        'manager_name' => manager_label($managerKey),
        'no_penawaran' => clean_text($row['no_penawaran'] ?? null),
        'client_name' => clean_text($row['nama_customer'] ?? null) ?: 'Tanpa Nama',
        'lokasi' => clean_text($row['lokasi'] ?? null),
        'prefix' => clean_text($row['prefix'] ?? null),
        'jenis_pekerjaan' => clean_text($row['jenis_kerjaan'] ?? null),
        'qty' => parse_int($row['qty'] ?? null) ?? 0,
        'total_project' => $totalProject,
        'paid_total' => $paidTotal,
        'outstanding' => $outstanding,
        'status' => $status,
        'start_date' => $startDate,
        'end_date' => $paidOffDate,
        'payments' => $payments,
    ];
}

function resolve_status(?string $statusValue, float $totalProject, float $paidTotal, float $outstanding): string
{
    if ($outstanding <= 0 || ($totalProject > 0 && $paidTotal >= $totalProject)) {
        return 'selesai';
    }

    $statusText = Str::lower(trim((string) $statusValue));

    return str_contains($statusText, 'done') || str_contains($statusText, 'selesai')
        ? 'selesai'
        : (str_contains($statusText, 'progress') ? 'on-progress' : 'planning');
}

function canonical_manager_key(string $name): string
{
    $normalized = normalize_manager($name);

    if ($normalized === '') {
        return '';
    }

    $parts = preg_split('/\s+/', $normalized) ?: [];

    return (string) end($parts);
}

function manager_label(string $key): string
{
    return 'Pak '.Str::title($key);
}

function add_payment(array &$payments, string $stage, ?string $amountValue, ?string $dateValue, ?string $destination): void
{
    $amount = parse_money($amountValue);

    if ($amount === null || $amount <= 0) {
        return;
    }

    $payments[] = [
        'stage' => $stage,
        'amount' => $amount,
        'date' => parse_date($dateValue) ?? '2026-04-01',
        'destination' => clean_text($destination) ?: 'Lainnya',
    ];
}

function find_project(array $row, ProjectManager $manager): ?Project
{
    $query = Project::query()
        ->where('project_manager_id', $manager->id)
        ->whereRaw('LOWER(TRIM(bulan)) = ?', ['april'])
        ->where('tahun', 2026);

    if ($row['no_penawaran']) {
        $match = (clone $query)
            ->where('no_penawaran', $row['no_penawaran'])
            ->whereHas('client', fn ($q) => $q->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower($row['client_name'])]))
            ->first();

        if ($match) {
            return $match;
        }
    }

    return (clone $query)
        ->whereHas('client', fn ($q) => $q->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower($row['client_name'])]))
        ->whereRaw('LOWER(TRIM(COALESCE(jenis_pekerjaan, ""))) = ?', [Str::lower($row['jenis_pekerjaan'] ?? '')])
        ->first();
}

function clean_text(?string $value): ?string
{
    $value = trim((string) $value);

    return $value === '' || $value === '-' ? null : $value;
}

function parse_money(?string $value): ?float
{
    $value = clean_text($value);

    if ($value === null) {
        return null;
    }

    $number = preg_replace('/[^0-9,.-]/', '', $value);

    if ($number === '') {
        return null;
    }

    if (str_contains($number, ',') && str_contains($number, '.')) {
        $number = str_replace('.', '', $number);
        $number = str_replace(',', '.', $number);
    } elseif (substr_count($number, ',') === 1 && ! str_contains($number, '.')) {
        $parts = explode(',', $number);
        $number = strlen(end($parts)) === 3 ? str_replace(',', '', $number) : str_replace(',', '.', $number);
    } elseif (substr_count($number, ',') > 1 && ! str_contains($number, '.')) {
        $number = str_replace(',', '', $number);
    } elseif (substr_count($number, '.') === 1) {
        $parts = explode('.', $number);
        $number = strlen(end($parts)) === 3 ? str_replace('.', '', $number) : $number;
    } elseif (substr_count($number, '.') > 1) {
        $number = str_replace('.', '', $number);
    } else {
        $number = str_replace(',', '.', $number);
    }

    return (float) $number;
}

function parse_int(?string $value): ?int
{
    $value = clean_text($value);

    if ($value === null) {
        return null;
    }

    $number = preg_replace('/[^0-9-]/', '', $value);

    return $number === '' ? null : (int) $number;
}

function parse_date(?string $value): ?string
{
    $value = clean_text($value);

    if ($value === null) {
        return null;
    }

    foreach (['Y-m-d', 'm/d/Y', 'd/m/Y', 'd-m-Y'] as $format) {
        try {
            return Carbon::createFromFormat($format, $value)->toDateString();
        } catch (Throwable) {
            //
        }
    }

    return Carbon::parse($value)->toDateString();
}

function money(float|int $value): string
{
    return number_format((float) $value, 0, ',', '.');
}

function print_database_summary(array $csvRows): void
{
    $csvKeys = collect($csvRows)->mapWithKeys(fn (array $row) => [row_key($row) => true]);
    $projects = Project::with(['projectManager', 'client', 'payments'])
        ->whereRaw('LOWER(TRIM(bulan)) = ?', ['april'])
        ->where('tahun', 2026)
        ->get()
        ->groupBy(fn (Project $project) => canonical_manager_key($project->projectManager->name));

    echo "Ringkasan database setelah sync:".PHP_EOL;

    foreach (collect($csvRows)->pluck('manager_key')->unique()->sort()->values() as $managerKey) {
        $items = $projects->get($managerKey, collect());

        printf(
            "DB %s: %d proyek | total proyek Rp%s | uang masuk Rp%s | sisa Rp%s\n",
            manager_label($managerKey),
            $items->count(),
            money($items->sum('total_project')),
            money($items->sum(fn (Project $project) => $project->payments->sum('amount'))),
            money($items->sum(fn (Project $project) => $project->outstanding_balance))
        );
    }

    $extras = $projects
        ->flatten(1)
        ->filter(fn (Project $project) => ! $csvKeys->has(project_key($project)))
        ->values();

    if ($extras->isNotEmpty()) {
        echo PHP_EOL."Data database yang tidak ada di CSV:".PHP_EOL;

        foreach ($extras as $project) {
            printf(
                "#%d | %s | %s | %s | Rp%s | paid Rp%s\n",
                $project->id,
                $project->projectManager->name,
                $project->no_penawaran ?: '-',
                $project->client->name ?? $project->project_name,
                money((float) $project->total_project),
                money((float) $project->payments->sum('amount'))
            );
        }
    }
}

function row_key(array $row): string
{
    return implode('|', [
        $row['manager_key'],
        Str::lower($row['no_penawaran'] ?: '-'),
        Str::lower($row['client_name']),
        Str::lower($row['jenis_pekerjaan'] ?: ''),
        (string) (int) $row['total_project'],
    ]);
}

function project_key(Project $project): string
{
    return implode('|', [
        ProjectManager::normalizeName($project->projectManager->name),
        Str::lower($project->no_penawaran ?: '-'),
        Str::lower($project->client->name ?? $project->project_name),
        Str::lower($project->jenis_pekerjaan ?: ''),
        (string) (int) $project->total_project,
    ]);
}

function prune_extra_projects(array $csvRows): int
{
    $csvKeys = collect($csvRows)->mapWithKeys(fn (array $row) => [row_key($row) => true]);
    $projects = Project::with(['projectManager', 'client'])
        ->whereRaw('LOWER(TRIM(bulan)) = ?', ['april'])
        ->where('tahun', 2026)
        ->get();

    $deleted = 0;

    foreach ($projects as $project) {
        if ($csvKeys->has(project_key($project))) {
            continue;
        }

        $project->delete();
        $deleted++;
    }

    return $deleted;
}
