<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Client;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\ProjectLog;
use App\Models\ProjectManager;
use App\Models\WorkType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'project_manager_id' => 'nullable|exists:project_managers,id',
            'jenis_pekerjaan' => 'nullable|string|max:255',
            'bulan' => 'nullable|in:Januari,Februari,Maret,April,Mei,Juni,Juli,Agustus,September,Oktober,November,Desember',
            'tahun' => 'nullable|integer|min:2025|max:2100',
            'start_month' => 'nullable|date_format:Y-m|after_or_equal:2025-01',
            'end_month' => 'nullable|date_format:Y-m|after_or_equal:2025-01',
            'status' => 'nullable|in:planning,on-progress,selesai',
            'sort' => 'nullable|in:latest,client,batch,bulan_asc,bulan_desc,total_high,total_low,status',
        ]);

        [$startDate, $endDate] = $this->projectPeriodDates($filters);

        $projects = Project::with(['client', 'projectManager'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('project_name', 'like', "%{$search}%")
                        ->orWhere('no_penawaran', 'like', "%{$search}%")
                        ->orWhere('jenis_pekerjaan', 'like', "%{$search}%")
                        ->orWhere('lokasi', 'like', "%{$search}%")
                        ->orWhere('batch', $search)
                        ->orWhereHas('client', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('projectManager', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('workTypes', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('category', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['project_manager_id'] ?? null, fn ($query, $managerId) => $query->where('project_manager_id', $managerId))
            ->when($filters['bulan'] ?? null, fn ($query, $bulan) => $query->whereRaw('LOWER(TRIM(bulan)) = ?', [Str::lower($bulan)]))
            ->when($filters['tahun'] ?? null, fn ($query, $tahun) => $query->where(function ($query) use ($tahun) {
                $query->where('tahun', $tahun)
                    ->orWhere(function ($query) use ($tahun) {
                        $query->whereNull('tahun')->whereYear('start_date', $tahun);
                    });
            }))
            ->when($startDate && $endDate, fn ($query) => $this->filterProjectsByPeriod($query, $startDate, $endDate))
            ->when($filters['jenis_pekerjaan'] ?? null, function ($query, $jenisPekerjaan) {
                $query->where(function ($query) use ($jenisPekerjaan) {
                    $query->whereHas('workTypes', fn ($query) => $query->where('name', $jenisPekerjaan))
                        ->orWhere('jenis_pekerjaan', $jenisPekerjaan);
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));

        $sort = $filters['sort'] ?? 'latest';

        if ($sort === 'latest' && (($filters['bulan'] ?? null) || ($filters['tahun'] ?? null))) {
            $this->orderProjectsByProjectDate($projects);
        } else {
            match ($sort) {
            'client' => $projects->orderBy('project_name'),
            'batch' => $projects->orderBy('batch'),
            'bulan_asc' => $this->orderProjectsByMonth($projects),
            'bulan_desc' => $this->orderProjectsByMonth($projects, 'desc'),
            'total_high' => $projects->orderByDesc('total_project'),
            'total_low' => $projects->orderBy('total_project'),
            'status' => $projects->orderBy('status')->latest(),
            default => $projects->latest(),
            };
        }

        $projects = $projects->paginate(10)->withQueryString();
        $progressReminderCount = Project::needsProgressReminder()->count();

        $projectManagers = ProjectManager::uniqueByNormalizedName();
        $jobTypes = WorkType::orderBy('category')->orderBy('name')->pluck('name');
        $managers = $projectManagers;
        $workTypes = WorkType::orderBy('category')->orderBy('name')->get();
        $clients = Client::orderBy('name')->get(['id', 'name']);
        $paymentAccounts = PaymentAccount::where('is_active', true)
            ->orderBy('label')
            ->get();
        $yearOptions = $this->projectYearOptions();
        $clientBatchMap = Project::with('client')
            ->get()
            ->filter(fn ($project) => $project->client?->name)
            ->groupBy(fn ($project) => strtolower(trim($project->client->name)))
            ->map(fn ($projects) => ((int) $projects->max('batch')) + 1);

        return view('projects.index', [
            'projects' => $projects,
            'search' => $filters['search'] ?? null,
            'projectManagers' => $projectManagers,
            'jobTypes' => $jobTypes,
            'managers' => $managers,
            'workTypes' => $workTypes,
            'clients' => $clients,
            'clientBatchMap' => $clientBatchMap,
            'paymentAccounts' => $paymentAccounts,
            'filters' => $filters,
            'yearOptions' => $yearOptions,
            'progressReminderCount' => $progressReminderCount,
        ]);
    }


    public function create()
    {
        $managers = ProjectManager::uniqueByNormalizedName();
        $workTypes = WorkType::orderBy('category')->orderBy('name')->get();
        $clients = Client::orderBy('name')->get(['id', 'name']);
        $paymentAccounts = PaymentAccount::where('is_active', true)
            ->orderBy('label')
            ->get();
        $yearOptions = $this->projectYearOptions();
        $clientBatchMap = Project::with('client')
            ->get()
            ->filter(fn ($project) => $project->client?->name)
            ->groupBy(fn ($project) => strtolower(trim($project->client->name)))
            ->map(fn ($projects) => ((int) $projects->max('batch')) + 1);

        return view('projects.create', compact('managers', 'workTypes', 'clients', 'clientBatchMap', 'paymentAccounts', 'yearOptions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'no_penawaran' => 'nullable|string|max:255',
            'client_name' => 'required|string|max:255',
            'batch' => 'nullable|integer|min:1',
            'auto_batch' => 'nullable|boolean',
            'project_manager_id' => 'required|exists:project_managers,id',
            'bulan' => 'nullable|string|max:50',
            'tahun' => 'nullable|integer|min:2025|max:2100',
            'lokasi' => 'nullable|string|max:255',
            'location_latitude' => 'nullable|numeric|between:-90,90',
            'location_longitude' => 'nullable|numeric|between:-180,180',
            'work_type_ids' => 'nullable|array',
            'work_type_ids.*' => 'integer|exists:work_types,id',
            'new_work_type_name' => 'nullable|string|max:255',
            'new_work_type_category' => 'nullable|string|max:255',
            'qty' => 'nullable|integer|min:0',
            'total_project' => 'nullable|numeric|min:0',
            'payment_type' => 'required|in:lunas,cicil',
            'start_date' => 'required|date|after_or_equal:2025-01-01',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'dp_amount' => 'nullable|numeric|min:1',
            'dp_payment_account_id' => 'nullable|exists:payment_accounts,id',
            'dp_destination' => 'nullable|string|max:255',
            'dp_account_name' => 'nullable|string|max:255',
            'dp_account_number' => 'nullable|string|max:255',
            'dp_note' => 'nullable|string|max:1000',
            'dp_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        $data['client_name'] = trim($data['client_name']);

        $client = Client::firstOrCreate(
            ['name' => $data['client_name']],
            ['type' => 'individual']
        );

        $data['batch'] = $request->boolean('auto_batch')
            ? $this->nextBatchForClient($client)
            : ($data['batch'] ?? $this->nextBatchForClient($client));

        $workTypeIds = $data['work_type_ids'] ?? [];
        $newWorkTypeName = trim((string) ($data['new_work_type_name'] ?? ''));

        if ($newWorkTypeName !== '') {
            $newWorkType = WorkType::query()
                ->whereRaw('LOWER(name) = ?', [Str::lower($newWorkTypeName)])
                ->first();

            if (! $newWorkType) {
                $newCategory = trim((string) ($data['new_work_type_category'] ?? ''));
                $newWorkType = WorkType::create([
                    'name' => $newWorkTypeName,
                    'category' => $newCategory !== '' ? $newCategory : null,
                ]);
            }

            $workTypeIds[] = $newWorkType->id;
            $workTypeIds = array_values(array_unique($workTypeIds));
        }
        $dpAccount = ! empty($data['dp_payment_account_id'])
            ? PaymentAccount::findOrFail($data['dp_payment_account_id'])
            : null;
        $dpData = [
            'amount' => $data['dp_amount'] ?? null,
            'payment_destination' => $dpAccount?->payment_destination ?? ($data['dp_destination'] ?? null),
            'account_name' => $dpAccount?->account_name ?? ($data['dp_account_name'] ?? null),
            'account_number' => $dpAccount?->account_number ?? ($data['dp_account_number'] ?? null),
            'note' => $data['dp_note'] ?? null,
            'proof' => $request->file('dp_proof'),
        ];

        unset($data['work_type_ids'], $data['new_work_type_name'], $data['new_work_type_category'], $data['dp_amount'], $data['dp_payment_account_id'], $data['dp_destination'], $data['dp_account_name'], $data['dp_account_number'], $data['dp_note'], $data['dp_proof']);
        $data['jenis_pekerjaan'] = $this->workTypeSummary($workTypeIds);
        $dpDate = Carbon::parse($data['start_date']);
        $data['bulan'] = Project::monthNameFromDate($dpDate);
        $data['tahun'] = $dpDate->year;
        $data['project_name'] = $data['client_name'];
        $data['client_id'] = $client->id;
        $data['end_date'] = $data['end_date'] ?? null;
        $data['status'] = $data['end_date'] ? 'selesai' : 'on-progress';
        unset($data['client_name']);

        $project = Project::create($data);
        $project->workTypes()->sync($workTypeIds);
        $this->createInitialDpPayment($project, $dpData);
        $project->syncPeriodFromFirstDp();
        $project->syncPaymentStatus();

        return redirect()
            ->route('projects.index')
            ->with('success', 'Proyek berhasil ditambahkan');
    }

    public function importCsv(Request $request)
    {
        $data = $request->validate([
            'project_csv' => 'required|file|mimes:csv,txt|max:5120',
            'import_year' => 'required|integer|min:2025|max:2100',
        ]);
        $importYear = $data['import_year'] ?? null;

        $file = $data['project_csv']->getRealPath();
        $delimiter = $this->detectCsvDelimiter($file);
        $handle = fopen($file, 'r');

        if ($handle === false) {
            return back()->withErrors(['project_csv' => 'File CSV tidak bisa dibaca.']);
        }

        $headers = $this->normalizeCsvHeaders(fgetcsv($handle, 0, $delimiter) ?: []);

        if (empty($headers)) {
            fclose($handle);

            return back()->withErrors(['project_csv' => 'CSV kosong atau header tidak ditemukan.']);
        }

        $imported = 0;
        $skipped = [];

        DB::transaction(function () use ($handle, $delimiter, $headers, $importYear, &$imported, &$skipped) {
            $rowNumber = 1;

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rowNumber++;

                if ($this->isBlankCsvRow($row)) {
                    continue;
                }

                $row = array_pad($row, count($headers), null);
                $rowData = array_combine($headers, array_slice($row, 0, count($headers)));

                try {
                    $this->createProjectFromCsvRow($rowData, $importYear);
                    $imported++;
                } catch (\Throwable $exception) {
                    $skipped[] = 'Baris '.$rowNumber.': '.$exception->getMessage();
                }
            }
        });

        fclose($handle);

        $message = $imported.' proyek berhasil diimport dari CSV.';

        if (! empty($skipped)) {
            $message .= ' '.count($skipped).' baris dilewati: '.implode(' | ', array_slice($skipped, 0, 5));
        }

        return redirect()
            ->route('projects.index')
            ->with($imported > 0 ? 'success' : 'error', $message);
    }

    public function show(Project $project)
    {
        $project->load([
            'client',
            'projectManager',
            'workTypes',
            'payments' => fn ($query) => $query->latest('payment_date'),
            'logs' => fn ($query) => $query->latest(),
        ]);
        $paymentAccounts = PaymentAccount::where('is_active', true)
            ->orderBy('label')
            ->get();

        return view('projects.show', compact('project', 'paymentAccounts'));
    }

    public function edit(Project $project)
    {
        $managers = ProjectManager::uniqueByNormalizedName();
        $workTypes = WorkType::orderBy('category')->orderBy('name')->get();
        $yearOptions = $this->projectYearOptions();
        $project->load(['client', 'workTypes']);

        return view('projects.edit', compact('project', 'managers', 'workTypes', 'yearOptions'));
    }

    public function update(Request $request, Project $project)
    {
        $request->validate([
            'no_penawaran' => 'nullable|string|max:255',
            'client_name' => 'required|string|max:255',
            'batch' => 'required|integer|min:1',
            'project_manager_id' => 'required|exists:project_managers,id',
            'bulan' => 'nullable|string|max:50',
            'tahun' => 'nullable|integer|min:2025|max:2100',
            'lokasi' => 'nullable|string|max:255',
            'location_latitude' => 'nullable|numeric|between:-90,90',
            'location_longitude' => 'nullable|numeric|between:-180,180',
            'work_type_ids' => 'nullable|array',
            'work_type_ids.*' => 'integer|exists:work_types,id',
            'qty' => 'nullable|integer|min:0',
            'total_project' => 'nullable|numeric|min:0',
            'payment_type' => 'required|in:lunas,cicil',
            'start_date' => 'required|date|after_or_equal:2025-01-01',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'update_note' => 'nullable|string|max:1000',
            'return_to' => 'nullable|in:payments,project_payments',
        ]);

        $client = Client::firstOrCreate(
            ['name' => $request->client_name],
            ['type' => 'individual']
        );

        $oldTotal = (float) $project->total_project;

        $workTypeIds = $request->input('work_type_ids', []);

        $project->update([
            'no_penawaran' => $request->no_penawaran,
            'project_name' => $request->client_name,
            'client_id' => $client->id,
            'batch' => $request->batch,
            'project_manager_id' => $request->project_manager_id,
            'bulan' => Project::monthNameFromDate($request->start_date),
            'tahun' => Carbon::parse($request->start_date)->year,
            'lokasi' => $request->lokasi,
            'location_latitude' => $request->location_latitude,
            'location_longitude' => $request->location_longitude,
            'jenis_pekerjaan' => $this->workTypeSummary($workTypeIds),
            'qty' => $request->qty,
            'total_project' => $request->total_project,
            'payment_type' => $request->payment_type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ]);
        $project->workTypes()->sync($workTypeIds);

        $newTotal = (float) $project->total_project;

        if ($oldTotal !== $newTotal || $request->filled('update_note')) {
            ProjectLog::create([
                'project_id' => $project->id,
                'description' => sprintf(
                    'Update proyek. Nilai sebelumnya Rp %s, nilai baru Rp %s.%s',
                    number_format($oldTotal, 0, ',', '.'),
                    number_format($newTotal, 0, ',', '.'),
                    $request->filled('update_note') ? ' Catatan: '.$request->update_note : ''
                ),
                'progress_percent' => 0,
            ]);
        }

        $project->syncPeriodFromFirstDp();
        $project->syncPaymentStatus();

        $redirect = match ($request->input('return_to')) {
            'payments' => redirect()->route('payments.index', ['project_id' => $project->id]),
            'project_payments' => redirect()->route('projects.payments.index', $project),
            default => redirect()->route('projects.index'),
        };

        return $redirect->with('success', 'Proyek berhasil diperbarui');
    }

    public function destroy(Project $project)
    {
        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', 'Proyek berhasil dihapus');
    }

    private function nextBatchForClient(Client $client): int
    {
        return ((int) Project::where('client_id', $client->id)->max('batch')) + 1;
    }

    private function orderProjectsByMonth($query, string $direction = 'asc')
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';
        $monthOrder = [
            'januari' => 1,
            'februari' => 2,
            'maret' => 3,
            'april' => 4,
            'mei' => 5,
            'juni' => 6,
            'juli' => 7,
            'agustus' => 8,
            'september' => 9,
            'oktober' => 10,
            'november' => 11,
            'desember' => 12,
        ];

        $caseSql = 'CASE LOWER(bulan) ';

        foreach ($monthOrder as $month => $order) {
            $caseSql .= "WHEN '{$month}' THEN {$order} ";
        }

        $caseSql .= 'ELSE 99 END';

        return $query
            ->orderByRaw("CASE WHEN bulan IS NULL OR bulan = '' THEN 1 ELSE 0 END")
            ->orderByRaw("COALESCE(tahun, {$this->projectYearSql('start_date')}) {$direction}")
            ->orderByRaw("{$caseSql} {$direction}")
            ->latest();
    }

    private function orderProjectsByProjectDate($query)
    {
        return $query
            ->orderByRaw("CASE WHEN start_date IS NULL THEN 1 ELSE 0 END")
            ->orderBy('start_date')
            ->leftJoin('clients as sort_clients', 'projects.client_id', '=', 'sort_clients.id')
            ->select('projects.*')
            ->orderByRaw('COALESCE(sort_clients.name, projects.project_name)');
    }

    private function createProjectFromCsvRow(array $row, ?int $importYear = null): Project
    {
        $clientName = $this->csvValue($row, ['client_name', 'nama_client', 'nama_customer', 'client', 'nama_pelanggan', 'customer']);
        $managerName = $this->csvValue($row, ['project_manager', 'pm', 'manager', 'nama_pm']);

        if ($clientName === null) {
            throw new \RuntimeException('Nama Client wajib diisi.');
        }

        if ($managerName === null) {
            throw new \RuntimeException('Project Manager wajib diisi.');
        }

        $client = Client::firstOrCreate(
            ['name' => $clientName],
            ['type' => 'individual']
        );

        $manager = ProjectManager::firstOrCreateByNormalizedName($managerName);
        $workTypeValue = $this->csvValue($row, ['jenis_pekerjaan', 'jenis_kerjaan', 'work_type', 'tipe_pekerjaan', 'pekerjaan']);
        $workTypeIds = $this->csvWorkTypeIds($workTypeValue);
        $dpDate = $this->parseCsvDate($this->csvValue($row, ['start_date', 'tanggal_dp', 'tanggal_mulai', 'tgl_dp']), $importYear);
        $progressDate = $this->parseCsvDate($this->csvValue($row, ['tanggal_p1', 'tgl_p1', 'tanggal_progress_1']), $importYear);
        $progress2Date = $this->parseCsvDate($this->csvValue($row, ['tanggal_p2', 'tgl_p2', 'tanggal_progress_2']), $importYear);
        $progress3Date = $this->parseCsvDate($this->csvValue($row, ['tanggal_p3', 'tgl_p3', 'tanggal_progress_3']), $importYear);
        $paidOffDate = $this->parseCsvDate($this->csvValue($row, ['end_date', 'tanggal_pl', 'tanggal_pelunasan', 'tanggal_selesai', 'tgl_lunas']), $importYear);
        $monthValue = $this->csvValue($row, ['bulan', 'month']);
        $year = $this->parseCsvInteger($this->csvValue($row, ['tahun', 'year'])) ?? $this->csvYearFromMonth($monthValue) ?? $importYear;
        $startDate = $dpDate ?? $progressDate ?? $progress2Date ?? $progress3Date ?? $paidOffDate ?? $this->dateFromCsvMonth($monthValue, $year);
        $bulan = Project::monthNameFromDate($startDate);
        $projectYear = Carbon::parse($startDate)->year;
        $timestamp = Carbon::parse($startDate)->startOfDay();
        $totalProject = $this->parseCsvMoney($this->csvValue($row, ['total_project', 'total_proyek', 'nilai_proyek', 'total', 'harga'])) ?? 0;
        $reportedPaid = $this->parseCsvMoney($this->csvValue($row, ['uang_masuk', 'total_uang_masuk', 'paid_total']));
        $reportedOutstanding = $this->parseCsvMoney($this->csvValue($row, ['sisa', 'outstanding', 'sisa_pembayaran']));
        $status = $this->resolveCsvProjectStatus($this->csvValue($row, ['status']), $totalProject, $reportedPaid, $reportedOutstanding, $paidOffDate);

        $project = Project::create([
            'no_penawaran' => $this->csvValue($row, ['no_penawaran', 'nomor_penawaran', 'no_pen', 'quotation']),
            'project_name' => $clientName,
            'project_manager_id' => $manager->id,
            'client_id' => $client->id,
            'batch' => $this->parseCsvInteger($this->csvValue($row, ['batch'])) ?? $this->nextBatchForClient($client),
            'bulan' => $bulan,
            'tahun' => $projectYear,
            'lokasi' => $this->csvValue($row, ['lokasi', 'location', 'alamat']),
            'prefix' => null,
            'jenis_pekerjaan' => $this->workTypeSummary($workTypeIds) ?: $workTypeValue,
            'qty' => 0,
            'total_project' => $totalProject,
            'payment_type' => $this->parseCsvPaymentType($this->csvValue($row, ['payment_type', 'jenis_pembayaran', 'tipe_pembayaran'])) ?? 'cicil',
            'start_date' => $startDate,
            'end_date' => $status === 'selesai' ? $paidOffDate : null,
            'status' => $status,
        ]);

        $project->workTypes()->sync($workTypeIds);

        $this->createCsvPayment($project, 'dp', $this->csvValue($row, ['dp_amount', 'nominal_dp', 'down_payment', 'dp', 'uang_muka']), $dpDate, $this->csvValue($row, ['dp_destination', 'dp_masuk_ke', 'transfer_by_1', 'rekening', 'bank']), 'Down Payment');
        $this->createCsvPayment($project, 'progress', $this->csvValue($row, ['progress_1', 'progress']), $progressDate, $this->csvValue($row, ['transfer_by_2']), 'Progress 1');
        $this->createCsvPayment($project, 'progress', $this->csvValue($row, ['progress_2']), $progress2Date, $this->csvValue($row, ['transfer_by_3']), 'Progress 2');
        $this->createCsvPayment($project, 'progress', $this->csvValue($row, ['progress_3']), $progress3Date, $this->csvValue($row, ['transfer_by_4']), 'Progress 3');
        $this->createCsvPayment($project, 'pelunasan', $this->csvValue($row, ['pelunasan', 'lunas']), $paidOffDate, $this->csvValue($row, ['transfer_by_3', 'transfer_by_5']), 'Pelunasan');

        if ($project->payments()->count() === 0 && $reportedPaid !== null && $reportedPaid > 0) {
            $this->createCsvPayment(
                $project,
                $status === 'selesai' ? 'pelunasan' : 'progress',
                (string) $reportedPaid,
                $paidOffDate ?? $startDate,
                $this->csvValue($row, ['transfer_by_3', 'transfer_by_2', 'transfer_by_1']),
                'Uang Masuk'
            );
        }

        $this->syncImportedProjectStatus($project, $status, $paidOffDate);
        $project->syncPeriodFromFirstDp();
        $project->forceFill([
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ])->saveQuietly();

        return $project;
    }

    private function createCsvPayment(Project $project, string $stage, ?string $amountValue, ?string $date, ?string $destination, string $label): void
    {
        $amount = $this->parseCsvMoney($amountValue);

        if ($amount === null || $amount <= 0) {
            return;
        }

        Payment::create([
            'project_id' => $project->id,
            'payment_stage' => $stage,
            'payment_destination' => $this->csvPaymentDestination($destination),
            'amount' => $amount,
            'payment_date' => $date ?? $project->start_date ?? now()->toDateString(),
            'note' => 'Import CSV - '.$label,
        ]);
    }

    private function detectCsvDelimiter(string $file): string
    {
        $handle = fopen($file, 'r');
        $line = $handle ? (string) fgets($handle) : '';

        if ($handle) {
            fclose($handle);
        }

        $delimiters = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];

        return array_search(max($delimiters), $delimiters, true) ?: ',';
    }

    private function normalizeCsvHeaders(array $headers): array
    {
        return array_map(fn ($header) => Str::of((string) $header)
            ->replace("\xEF\xBB\xBF", '')
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->toString(), $headers);
    }

    private function isBlankCsvRow(array $row): bool
    {
        return collect($row)->every(fn ($value) => trim((string) $value) === '');
    }

    private function csvValue(array $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = trim((string) ($row[$key] ?? ''));

            if ($value !== '' && $value !== '-') {
                return $value;
            }
        }

        return null;
    }

    private function csvWorkTypeIds(?string $value): array
    {
        if ($value === null) {
            return [];
        }

        $workTypes = WorkType::get(['id', 'name'])
            ->mapWithKeys(fn ($workType) => [Str::lower(trim($workType->name)) => $workType->id]);

        return collect(preg_split('/[,;|]+/', $value))
            ->map(fn ($name) => trim($name))
            ->filter()
            ->map(fn ($name) => $workTypes[Str::lower($name)] ?? null)
            ->filter()
            ->values()
            ->all();
    }

    private function parseCsvDate(?string $value, ?int $fallbackYear = null): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($fallbackYear && ! preg_match('/\b(20\d{2}|19\d{2})\b/', $value)) {
            foreach (['m/d', 'd/m', 'd-m', 'd M', 'd F'] as $format) {
                try {
                    return Carbon::createFromFormat($format.' Y', $value.' '.$fallbackYear)->toDateString();
                } catch (\Throwable) {
                    //
                }
            }
        }

        foreach (['Y-m-d', 'm/d/Y', 'd/m/Y', 'd-m-Y', 'd M Y', 'd F Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->toDateString();
            } catch (\Throwable) {
                //
            }
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            throw new \RuntimeException('Format tanggal tidak valid: '.$value);
        }
    }

    private function parseCsvInteger(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $number = preg_replace('/[^0-9-]/', '', $value);

        return $number === '' ? null : (int) $number;
    }

    private function parseCsvMoney(?string $value): ?float
    {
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
            $number = strlen(end($parts)) === 3
                ? str_replace(',', '', $number)
                : str_replace(',', '.', $number);
        } elseif (substr_count($number, ',') > 1 && ! str_contains($number, '.')) {
            $number = str_replace(',', '', $number);
        } elseif (substr_count($number, '.') === 1) {
            $parts = explode('.', $number);
            $number = strlen(end($parts)) === 3
                ? str_replace('.', '', $number)
                : $number;
        } elseif (substr_count($number, '.') > 1) {
            $number = str_replace('.', '', $number);
        } else {
            $number = str_replace(',', '.', $number);
        }

        return (float) $number;
    }

    private function parseCsvPaymentType(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = Str::lower($value);

        return str_contains($value, 'lunas') ? 'lunas' : 'cicil';
    }

    private function csvPaymentDestination(?string $value): string
    {
        if ($value === null) {
            return 'Lainnya';
        }

        $name = Str::of($value)
            ->lower()
            ->replaceMatches('/^bca\s*-\s*/', '')
            ->replaceMatches('/\s+/', ' ')
            ->trim()
            ->title()
            ->toString();

        return 'BCA - '.$name;
    }

    private function resolveCsvProjectStatus(?string $statusValue, float $totalProject, ?float $reportedPaid, ?float $reportedOutstanding, ?string $paidOffDate): string
    {
        if ($reportedOutstanding !== null) {
            return $reportedOutstanding <= 0 ? 'selesai' : 'on-progress';
        }

        if ($reportedPaid !== null && $totalProject > 0) {
            return $reportedPaid >= $totalProject ? 'selesai' : 'on-progress';
        }

        $status = $this->parseCsvStatus($statusValue);

        if ($status !== null) {
            return $status;
        }

        return $paidOffDate ? 'selesai' : 'on-progress';
    }

    private function syncImportedProjectStatus(Project $project, string $status, ?string $paidOffDate): void
    {
        $project->forceFill([
            'status' => $status,
            'end_date' => $status === 'selesai' ? ($paidOffDate ?? $project->end_date) : null,
        ])->saveQuietly();
    }

    private function dateFromCsvMonth(?string $value, ?int $year = null): string
    {
        $month = $this->csvMonthNumber($value);

        if ($month === null) {
            return now()->toDateString();
        }

        return Carbon::create($year ?: (int) now()->year, $month, 1)->toDateString();
    }

    private function csvMonthName(?string $value): ?string
    {
        $month = $this->csvMonthNumber($value);

        if ($month === null) {
            return null;
        }

        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ][$month];
    }

    private function normalizeProjectMonth(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return $this->csvMonthName($value) ?? trim($value);
    }

    private function csvYearFromMonth(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        preg_match('/\b(20\d{2}|19\d{2})\b/', $value, $matches);

        return isset($matches[1]) ? (int) $matches[1] : null;
    }

    private function csvMonthNumber(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $month = Str::of($value)
            ->lower()
            ->replaceMatches('/\b(20\d{2}|19\d{2})\b/', '')
            ->trim()
            ->toString();

        return [
            'januari' => 1,
            'january' => 1,
            'jan' => 1,
            'februari' => 2,
            'february' => 2,
            'feb' => 2,
            'maret' => 3,
            'march' => 3,
            'mar' => 3,
            'april' => 4,
            'apr' => 4,
            'mei' => 5,
            'may' => 5,
            'juni' => 6,
            'june' => 6,
            'jun' => 6,
            'juli' => 7,
            'july' => 7,
            'jul' => 7,
            'agustus' => 8,
            'august' => 8,
            'aug' => 8,
            'september' => 9,
            'sep' => 9,
            'oktober' => 10,
            'october' => 10,
            'oct' => 10,
            'november' => 11,
            'nov' => 11,
            'desember' => 12,
            'december' => 12,
            'dec' => 12,
        ][$month] ?? null;
    }

    private function parseCsvStatus(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = Str::lower($value);

        return match (true) {
            str_contains($value, 'done'), str_contains($value, 'selesai') => 'selesai',
            str_contains($value, 'progress') => 'on-progress',
            str_contains($value, 'plan') => 'planning',
            default => null,
        };
    }

    private function workTypeSummary(array $workTypeIds): ?string
    {
        if (empty($workTypeIds)) {
            return null;
        }

        return WorkType::whereIn('id', $workTypeIds)
            ->orderBy('category')
            ->orderBy('name')
            ->pluck('name')
            ->implode(', ');
    }

    private function projectPeriodDates(array $filters): array
    {
        $startMonth = $filters['start_month'] ?? null;
        $endMonth = $filters['end_month'] ?? null;

        if (! $startMonth && ! $endMonth) {
            return [null, null];
        }

        $startMonth ??= $endMonth;
        $endMonth ??= $startMonth;

        $startDate = Carbon::createFromFormat('Y-m-d', $startMonth.'-01')->startOfMonth();
        $endDate = Carbon::createFromFormat('Y-m-d', $endMonth.'-01')->endOfMonth();

        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfMonth(), $startDate->copy()->endOfMonth()];
        }

        return [$startDate, $endDate];
    }

    private function projectYearOptions(): array
    {
        $years = Project::query()
            ->selectRaw("COALESCE(tahun, {$this->projectYearSql('start_date')}) as project_year")
            ->where(function ($query) {
                $query->whereNotNull('tahun')
                    ->orWhereNotNull('start_date');
            })
            ->pluck('project_year')
            ->filter()
            ->map(fn ($year) => (int) $year)
            ->push((int) now()->year)
            ->push((int) now()->addYear()->year)
            ->filter(fn ($year) => $year >= 2025)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return empty($years) ? range(2025, (int) now()->addYear()->year) : $years;
    }

    private function projectYearSql(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', {$column}) AS INTEGER)"
            : "YEAR({$column})";
    }

    private function filterProjectsByPeriod($query, Carbon $startDate, Carbon $endDate)
    {
        $monthNames = $this->monthNamesBetween($startDate, $endDate);

        return $query->where(function ($query) use ($startDate, $endDate, $monthNames) {
            $query->whereBetween('start_date', [$startDate, $endDate])
                ->orWhereBetween('end_date', [$startDate, $endDate])
                ->orWhereHas('payments', fn ($query) => $query->whereBetween('payment_date', [$startDate, $endDate]))
                ->orWhere(function ($query) use ($monthNames) {
                    $query->whereNull('start_date')
                        ->whereNull('end_date')
                        ->whereIn(DB::raw('LOWER(TRIM(bulan))'), $monthNames);
                });
        });
    }

    private function monthNamesBetween(Carbon $startDate, Carbon $endDate): array
    {
        $months = [];
        $cursor = $startDate->copy()->startOfMonth();
        $lastMonth = $endDate->copy()->startOfMonth();

        while ($cursor->lte($lastMonth)) {
            $months[] = Str::lower($this->csvMonthName($cursor->format('F')) ?? $cursor->format('F'));
            $cursor->addMonth();
        }

        return array_values(array_unique($months));
    }

    private function createInitialDpPayment(Project $project, array $dpData): void
    {
        if (empty($dpData['amount'])) {
            return;
        }

        $payment = [
            'project_id' => $project->id,
            'payment_stage' => 'dp',
            'payment_destination' => $dpData['payment_destination'],
            'account_name' => $dpData['account_name'],
            'account_number' => $dpData['account_number'],
            'amount' => $dpData['amount'],
            'payment_date' => $project->start_date,
            'note' => $dpData['note'],
        ];

        if (! empty($dpData['proof'])) {
            $payment['proof_path'] = $dpData['proof']->store('payment-proofs', 'public');
        }

        Payment::create($payment);
    }
}
