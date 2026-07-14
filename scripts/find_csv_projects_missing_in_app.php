<?php

use App\Models\Project;
use App\Models\ProjectManager;
use Illuminate\Support\Str;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$csvPath = collect(array_slice($argv, 1))
    ->first(fn ($argument) => ! str_starts_with($argument, '--'))
    ?? 'C:/Users/chela/Downloads/REKAPAN PROYEK - APRIL 2026.csv';

$managerFilter = collect($argv)
    ->first(fn ($argument) => str_starts_with($argument, '--pm='));
$managerFilter = $managerFilter ? normalize_manager(substr($managerFilter, 5)) : null;

if (! is_file($csvPath)) {
    fwrite(STDERR, "CSV tidak ditemukan: {$csvPath}\n");
    exit(1);
}

$rows = read_csv_rows($csvPath)
    ->filter(fn (array $row) => Str::lower(trim((string) ($row['bulan'] ?? ''))) === 'april')
    ->map(fn (array $row) => normalize_row($row))
    ->filter(fn (array $row) => $managerFilter === null || $row['manager_key'] === $managerFilter)
    ->values();

$missing = [];

foreach ($rows as $index => $row) {
    if (! project_exists($row)) {
        $missing[] = ['csv_no' => $index + 2, ...$row];
    }
}

echo "CSV: {$csvPath}".PHP_EOL;
echo "Filter PM: ".($managerFilter ? manager_label($managerFilter) : 'Semua').PHP_EOL;
echo "Total baris CSV dicek: ".$rows->count().PHP_EOL;
echo "Tidak ada di aplikasi: ".count($missing).PHP_EOL.PHP_EOL;

if ($missing === []) {
    echo "Tidak ada data CSV yang hilang berdasarkan pencocokan saat ini.".PHP_EOL;
    exit(0);
}

foreach ($missing as $row) {
    printf(
        "Baris %d | %s | No %s | %s | %s | Total Rp%s | Paid Rp%s | Sisa Rp%s | Status %s\n",
        $row['csv_no'],
        $row['manager_name'],
        $row['no_penawaran'] ?: '-',
        $row['client_name'],
        $row['jenis_pekerjaan'] ?: '-',
        money($row['total_project']),
        money($row['paid_total']),
        money($row['outstanding']),
        $row['status_text'] ?: '-'
    );

    $similar = similar_projects($row);

    foreach ($similar as $project) {
        printf(
            "  Mirip di app: #%d | %s | %s | %s | %s %s | Total Rp%s\n",
            $project->id,
            $project->projectManager->name ?? '-',
            $project->no_penawaran ?: '-',
            $project->client->name ?? $project->project_name,
            $project->bulan ?: '-',
            $project->tahun ?: '-',
            money((float) $project->total_project)
        );
    }
}

function read_csv_rows(string $csvPath)
{
    $handle = fopen($csvPath, 'r');
    $headers = null;
    $rows = collect();

    while (($line = fgetcsv($handle)) !== false) {
        if ($headers === null) {
            $headers = array_map('normalize_header', $line);
            continue;
        }

        $line = array_pad($line, count($headers), null);
        $row = array_combine($headers, array_slice($line, 0, count($headers)));

        if (! collect($row)->every(fn ($value) => trim((string) $value) === '')) {
            $rows->push($row);
        }
    }

    fclose($handle);

    return $rows;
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

function normalize_row(array $row): array
{
    $managerName = clean_text($row['project_manager'] ?? null) ?: '';

    return [
        'manager_name' => $managerName,
        'manager_key' => normalize_manager($managerName),
        'no_penawaran' => clean_text($row['no_penawaran'] ?? null),
        'client_name' => clean_text($row['nama_customer'] ?? null) ?: 'Tanpa Nama',
        'jenis_pekerjaan' => clean_text($row['jenis_kerjaan'] ?? null),
        'total_project' => parse_money($row['total_proyek'] ?? null) ?? 0,
        'paid_total' => parse_money($row['uang_masuk'] ?? null) ?? 0,
        'outstanding' => parse_money($row['sisa'] ?? null) ?? 0,
        'status_text' => clean_text($row['status'] ?? null),
    ];
}

function project_exists(array $row): bool
{
    $query = Project::query()
        ->with(['projectManager', 'client'])
        ->whereRaw('LOWER(TRIM(bulan)) = ?', ['april'])
        ->where('tahun', 2026)
        ->whereHas('projectManager', function ($query) use ($row) {
            $query->whereIn('id', ProjectManager::orderBy('id')
                ->get()
                ->filter(fn (ProjectManager $manager) => ProjectManager::normalizeName($manager->name) === $row['manager_key'])
                ->pluck('id'));
        });

    if ($row['no_penawaran']) {
        $exactNo = (clone $query)
            ->where('no_penawaran', $row['no_penawaran'])
            ->whereHas('client', fn ($query) => $query->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower($row['client_name'])]))
            ->whereRaw('ABS(total_project - ?) < 1', [$row['total_project']])
            ->exists();

        if ($exactNo) {
            return true;
        }
    }

    return (clone $query)
        ->whereHas('client', fn ($query) => $query->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower($row['client_name'])]))
        ->whereRaw('LOWER(TRIM(COALESCE(jenis_pekerjaan, ""))) = ?', [Str::lower($row['jenis_pekerjaan'] ?? '')])
        ->whereRaw('ABS(total_project - ?) < 1', [$row['total_project']])
        ->exists();
}

function similar_projects(array $row)
{
    return Project::with(['projectManager', 'client'])
        ->where(function ($query) use ($row) {
            if ($row['no_penawaran']) {
                $query->orWhere('no_penawaran', $row['no_penawaran']);
            }

            $query->orWhereHas('client', fn ($query) => $query->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower($row['client_name'])]));
        })
        ->limit(5)
        ->get();
}

function normalize_manager(string $name): string
{
    return ProjectManager::normalizeName($name);
}

function manager_label(string $key): string
{
    return Str::title($key);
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

function money(float|int $value): string
{
    return number_format((float) $value, 0, ',', '.');
}
