<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Project;
use App\Models\ProjectLog;
use App\Models\ProjectManager;
use App\Models\WorkType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function projects(Request $request)
    {
        [$filters, $projectsQuery] = $this->filteredProjects($request);
        $projects = $projectsQuery
            ->latest()
            ->paginate(10);

        $projects->appends($request->query());

        $projectManagers = ProjectManager::uniqueByNormalizedName();
        $jobTypes = WorkType::orderBy('category')->orderBy('name')->pluck('name');
        $projectOptions = Project::with(['client', 'projectManager'])
            ->latest()
            ->get();
        $paymentAccounts = PaymentAccount::where('is_active', true)
            ->orderBy('label')
            ->get();
        $allPaymentAccounts = PaymentAccount::orderByDesc('is_active')
            ->orderBy('label')
            ->get();
        $selectedProject = $request->query('project_id')
            ? Project::with(['client', 'payments'])->find($request->query('project_id'))
            : null;

        return view('projects.payments.index', compact('projects', 'projectManagers', 'jobTypes', 'projectOptions', 'selectedProject', 'paymentAccounts', 'allPaymentAccounts'));
    }

    public function csv(Request $request)
    {
        [$filters, $query] = $this->filteredProjects($request);
        $projects = $query->orderBy('project_manager_id')->orderBy('project_name')->get();
        $totals = $this->projectTotals($projects);
        $filename = 'laporan-pembayaran-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($filters, $projects, $totals) {
            $output = fopen('php://output', 'w');

            fwrite($output, "\xEF\xBB\xBF");
            fwrite($output, "sep=;\r\n");
            $this->putCsvRow($output, ['Laporan Pembayaran Proyek']);
            $this->putCsvRow($output, ['Tanggal Cetak', now()->format('d/m/Y H:i')]);
            $this->putCsvRow($output, ['Periode', $this->periodLabel($filters)]);
            $this->putCsvRow($output, ['Filter Status', $this->paymentStatusLabel($filters['payment_status'])]);
            $this->putCsvRow($output, []);
            $this->putCsvRow($output, ['Ringkasan']);
            $this->putCsvRow($output, ['Jumlah Proyek', $totals['projectCount']]);
            $this->putCsvRow($output, ['Total Proyek', $totals['totalProject']]);
            $this->putCsvRow($output, ['Terbayar', $totals['totalPaid']]);
            $this->putCsvRow($output, ['Outstanding', $totals['totalOutstanding']]);
            $this->putCsvRow($output, []);
            $this->putCsvRow($output, ['No', 'Client', 'Project Manager', 'No Penawaran', 'Jenis Pekerjaan', 'Batch', 'Status', 'Total Proyek', 'Terbayar', 'Outstanding']);

            foreach ($projects as $index => $project) {
                $this->putCsvRow($output, [
                    $index + 1,
                    $project->client->name ?? $project->project_name,
                    $project->projectManager->name ?? '-',
                    $project->no_penawaran ?? '-',
                    $this->projectWorkTypeNames($project),
                    $project->batch ?? 1,
                    $this->projectStatusLabel($project->status),
                    (float) $project->total_project,
                    (float) $project->total_paid,
                    max(0, (float) $project->outstanding_balance),
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Request $request)
    {
        [$filters, $query] = $this->filteredProjects($request);
        $projects = $query->orderBy('project_manager_id')->orderBy('project_name')->get();
        $filename = 'laporan-pembayaran-'.now()->format('Y-m-d').'.pdf';

        return response($this->makePaymentsPdf($projects, $filters), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function filteredProjects(Request $request): array
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'project_manager_id' => 'nullable|exists:project_managers,id',
            'jenis_pekerjaan' => 'nullable|string|max:255',
            'payment_status' => 'nullable|in:outstanding,unpaid,on-progress,done',
            'start_month' => 'nullable|date_format:Y-m|after_or_equal:2025-01',
            'end_month' => 'nullable|date_format:Y-m|after_or_equal:2025-01',
        ]);

        $filters = [
            'search' => $filters['search'] ?? null,
            'project_manager_id' => $filters['project_manager_id'] ?? null,
            'jenis_pekerjaan' => $filters['jenis_pekerjaan'] ?? null,
            'payment_status' => $filters['payment_status'] ?? null,
            'start_month' => $filters['start_month'] ?? null,
            'end_month' => $filters['end_month'] ?? null,
        ];
        [$startDate, $endDate] = $this->periodDates($filters);

        $query = Project::with(['client', 'projectManager', 'payments', 'workTypes'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('project_name', 'like', "%{$search}%")
                        ->orWhere('no_penawaran', 'like', "%{$search}%")
                        ->orWhere('jenis_pekerjaan', 'like', "%{$search}%")
                        ->orWhere('lokasi', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('projectManager', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('workTypes', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['project_manager_id'] ?? null, fn ($query, $managerId) => $query->where('project_manager_id', $managerId))
            ->when($filters['jenis_pekerjaan'] ?? null, function ($query, $jenisPekerjaan) {
                $query->where(function ($query) use ($jenisPekerjaan) {
                    $query->whereHas('workTypes', fn ($query) => $query->where('name', $jenisPekerjaan))
                        ->orWhere('jenis_pekerjaan', $jenisPekerjaan);
                });
            })
            ->when($startDate && $endDate, fn ($query) => $this->filterProjectsByPeriod($query, $startDate, $endDate))
            ->when($filters['payment_status'], function ($query, $status) {
                match ($status) {
                    'outstanding' => $query->where('status', '!=', 'selesai'),
                    'unpaid' => $query->where('status', 'planning'),
                    'on-progress' => $query->where('status', 'on-progress'),
                    'done' => $query->where('status', 'selesai'),
                };
            });

        return [$filters, $query];
    }

    public function index(Project $project)
    {
        $project->load([
            'client',
            'projectManager',
            'workTypes',
            'logs' => fn ($query) => $query->latest(),
            'payments' => fn ($query) => $query->latest('payment_date'),
        ]);
        $paymentAccounts = PaymentAccount::where('is_active', true)
            ->orderBy('label')
            ->get();

        return view('projects.show', compact('project', 'paymentAccounts'));
    }

    public function store(Request $request, Project $project)
    {
        $this->createPayment($request, $project);

        return back()->with('success', 'Pembayaran berhasil ditambahkan');
    }

    public function storeDirect(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|exists:projects,id',
        ]);

        $project = Project::findOrFail($data['project_id']);

        $this->createPayment($request, $project);

        return redirect()
            ->route('payments.index', ['project_id' => $project->id])
            ->with('success', 'Pembayaran berhasil ditambahkan. Proyek tetap dipilih untuk input berikutnya.');
    }

    private function createPayment(Request $request, Project $project): Payment
    {
        $data = $request->validate([
            'payment_stage' => 'required|in:dp,progress,pelunasan',
            'payment_account_id' => 'nullable|exists:payment_accounts,id',
            'payment_destination' => 'nullable|required_without:payment_account_id|string|max:255',
            'account_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:1',
            'revised_total_project' => 'nullable|numeric|min:0',
            'payment_date' => 'required|date|after_or_equal:2025-01-01',
            'note' => 'nullable|string',
            'proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        $effectiveTotal = ($data['revised_total_project'] ?? null) !== null
            ? (float) $data['revised_total_project']
            : (float) $project->total_project;

        if ($effectiveTotal <= 0) {
            throw ValidationException::withMessages([
                'revised_total_project' => 'Total proyek belum diisi. Masukkan total proyek sebelum menyimpan pembayaran.',
            ]);
        }

        $paidAfterPayment = (float) $project->total_paid + (float) $data['amount'];

        if ($paidAfterPayment > $effectiveTotal) {
            throw ValidationException::withMessages([
                'amount' => 'Total pembayaran melebihi total proyek. Perbarui total proyek atau periksa kembali nominal pembayaran.',
            ]);
        }

        $this->applyProjectTotalRevision($project, $data['revised_total_project'] ?? null);
        $data = $this->applyPaymentAccount($data);

        if ($request->hasFile('proof')) {
            $data['proof_path'] = $request->file('proof')->store('payment-proofs', 'public');
        }

        unset($data['proof']);
        unset($data['payment_account_id']);
        unset($data['revised_total_project']);
        $data['project_id'] = $project->id;

        $payment = Payment::create($data);

        $this->syncProjectPaymentDates($project);
        $project->syncPaymentStatus();

        return $payment;
    }

    public function edit(Payment $payment)
    {
        $payment->load('project.client');
        $paymentAccounts = PaymentAccount::where('is_active', true)
            ->orderBy('label')
            ->get();

        return view('payments.edit', compact('payment', 'paymentAccounts'));
    }

    public function update(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'payment_stage' => 'required|in:dp,progress,pelunasan',
            'payment_account_id' => 'nullable|exists:payment_accounts,id',
            'payment_destination' => 'nullable|required_without:payment_account_id|string|max:255',
            'account_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date|after_or_equal:2025-01-01',
            'note' => 'nullable|string',
            'proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        $data = $this->applyPaymentAccount($data);

        if ($request->hasFile('proof')) {
            if ($payment->proof_path) {
                Storage::disk('public')->delete($payment->proof_path);
            }

            $data['proof_path'] = $request->file('proof')->store('payment-proofs', 'public');
        }

        unset($data['proof']);
        unset($data['payment_account_id']);
        $payment->update($data);

        $this->syncProjectPaymentDates($payment->project);
        $payment->project->syncPaymentStatus();

        return redirect()
            ->route('projects.show', $payment->project_id)
            ->with('success', 'Pembayaran berhasil diperbarui');
    }

    public function destroy(Payment $payment)
    {
        $project = $payment->project;

        if ($payment->proof_path) {
            Storage::disk('public')->delete($payment->proof_path);
        }

        $payment->delete();

        $this->syncProjectPaymentDates($project);
        $project->syncPaymentStatus();

        return back()->with('success', 'Pembayaran berhasil dihapus');
    }

    private function syncProjectPaymentDates(Project $project): void
    {
        $dpPayment = $project->payments()
            ->where('payment_stage', 'dp')
            ->oldest('payment_date')
            ->first();

        $paidOffPayment = $project->payments()
            ->where('payment_stage', 'pelunasan')
            ->latest('payment_date')
            ->first();

        if ($paidOffPayment) {
            $project->end_date = $paidOffPayment->payment_date;
        }

        $project->saveQuietly();
        $project->syncPeriodFromFirstDp();
    }

    private function applyProjectTotalRevision(Project $project, mixed $revisedTotal): void
    {
        if ($revisedTotal === null || $revisedTotal === '') {
            return;
        }

        $oldTotal = (float) $project->total_project;
        $newTotal = (float) $revisedTotal;

        if ($oldTotal === $newTotal) {
            return;
        }

        $project->forceFill(['total_project' => $newTotal])->save();

        ProjectLog::create([
            'project_id' => $project->id,
            'description' => sprintf(
                'Revisi total proyek dari form pembayaran. Nilai sebelumnya Rp %s, nilai baru Rp %s.',
                number_format($oldTotal, 0, ',', '.'),
                number_format($newTotal, 0, ',', '.')
            ),
            'progress_percent' => 0,
        ]);
    }

    private function applyPaymentAccount(array $data): array
    {
        if (empty($data['payment_account_id'])) {
            return $data;
        }

        $account = PaymentAccount::findOrFail($data['payment_account_id']);

        $data['payment_destination'] = $account->payment_destination;
        $data['account_name'] = $account->account_name;
        $data['account_number'] = $account->account_number;

        return $data;
    }

    private function projectTotals($projects): array
    {
        return [
            'projectCount' => $projects->count(),
            'totalProject' => (float) $projects->sum('total_project'),
            'totalPaid' => (float) $projects->sum(fn ($project) => $project->total_paid),
            'totalOutstanding' => (float) $projects->sum(fn ($project) => max(0, $project->outstanding_balance)),
        ];
    }

    private function paymentStatusLabel(?string $status): string
    {
        return match ($status) {
            'outstanding' => 'Outstanding',
            'unpaid' => 'Unpaid',
            'on-progress' => 'On Progress',
            'done' => 'Done',
            default => 'Semua Status',
        };
    }

    private function projectStatusLabel(?string $status): string
    {
        return match ($status) {
            'selesai' => 'Done',
            'on-progress' => 'On Progress',
            default => 'Unpaid',
        };
    }

    private function projectWorkTypeNames(Project $project): string
    {
        $names = $project->workTypes->pluck('name')->filter()->implode(', ');

        return $names !== '' ? $names : ($project->jenis_pekerjaan ?? '-');
    }

    private function putCsvRow($output, array $row): void
    {
        fputcsv($output, $row, ';', '"', '\\', "\r\n");
    }

    private function money(float $value): string
    {
        return 'Rp '.number_format($value, 0, ',', '.');
    }

    private function makePaymentsPdf($projects, array $filters): string
    {
        $pages = [];
        $content = '';
        $totals = $this->projectTotals($projects);
        $y = $this->startPaymentsPdfPage($content, $filters);

        $cards = [
            ['Jumlah Proyek', number_format($totals['projectCount'])],
            ['Total Proyek', $this->money($totals['totalProject'])],
            ['Terbayar', $this->money($totals['totalPaid'])],
            ['Outstanding', $this->money($totals['totalOutstanding'])],
        ];

        foreach ($cards as $index => [$label, $value]) {
            $x = 36 + ($index * 192);
            $content .= "1 1 1 rg\n{$x} ".($y - 58)." 176 58 re f\n";
            $content .= "0.86 0.89 0.96 RG\n{$x} ".($y - 58)." 176 58 re S\n";
            $this->pdfText($content, $x + 14, $y - 22, $label, 8, 'F2', [0.45, 0.48, 0.54]);
            $this->pdfText($content, $x + 14, $y - 44, $value, 13, 'F2', [0.18, 0.22, 0.28]);
        }

        $y -= 92;
        $columns = [
            ['label' => 'No', 'x' => 36, 'w' => 28, 'align' => 'center'],
            ['label' => 'Client', 'x' => 64, 'w' => 126],
            ['label' => 'Project Manager', 'x' => 190, 'w' => 112],
            ['label' => 'Jenis', 'x' => 302, 'w' => 104],
            ['label' => 'Batch', 'x' => 406, 'w' => 42, 'align' => 'center'],
            ['label' => 'Status', 'x' => 448, 'w' => 66],
            ['label' => 'Total', 'x' => 514, 'w' => 94, 'align' => 'right'],
            ['label' => 'Terbayar', 'x' => 608, 'w' => 94, 'align' => 'right'],
            ['label' => 'Outstanding', 'x' => 702, 'w' => 104, 'align' => 'right'],
        ];

        $this->drawPdfTableHeader($content, $y, $columns);
        $y -= 22;

        if ($projects->isEmpty()) {
            $this->pdfText($content, 46, $y - 11, 'Tidak ada proyek yang sesuai dengan filter.', 8, 'F1', [0.45, 0.48, 0.54]);
        }

        foreach ($projects as $index => $project) {
            if ($y < 72) {
                $pages[] = $content;
                $content = '';
                $y = $this->startPaymentsPdfPage($content, $filters);
                $this->drawPdfTableHeader($content, $y, $columns);
                $y -= 22;
            }

            $this->drawPdfTableRow($content, $y, $columns, [
                $index + 1,
                Str::limit($project->client->name ?? $project->project_name, 26, ''),
                Str::limit($project->projectManager->name ?? '-', 23, ''),
                Str::limit($this->projectWorkTypeNames($project), 21, ''),
                'B'.($project->batch ?? 1),
                $this->projectStatusLabel($project->status),
                $this->money((float) $project->total_project),
                $this->money((float) $project->total_paid),
                $this->money(max(0, (float) $project->outstanding_balance)),
            ]);
            $y -= 22;
        }

        $pages[] = $content;

        return $this->compilePdf($pages);
    }

    private function startPaymentsPdfPage(string &$content, array $filters): int
    {
        $content .= "0.96 0.98 1 rg\n0 0 842 595 re f\n";
        $content .= "0.37 0.47 0.87 rg\n36 526 770 1.5 re f\n";
        $this->pdfText($content, 36, 556, 'Chela Tama Perkasa', 18, 'F2', [0.18, 0.22, 0.28]);
        $this->pdfText($content, 36, 540, 'Laporan Pembayaran dan Outstanding Proyek', 9, 'F1', [0.45, 0.48, 0.54]);
        $this->pdfText($content, 650, 556, 'Tanggal Cetak', 8, 'F2', [0.45, 0.48, 0.54]);
        $this->pdfText($content, 650, 540, now()->format('d/m/Y H:i'), 10, 'F2', [0.18, 0.22, 0.28]);
        $filterText = 'Filter: Status '.$this->paymentStatusLabel($filters['payment_status'])
            .' | PM '.($filters['project_manager_id'] ?: 'Semua')
            .' | Jenis '.($filters['jenis_pekerjaan'] ?: 'Semua')
            .' | Periode '.$this->periodLabel($filters)
            .' | Pencarian '.($filters['search'] ?: '-');
        $this->pdfText($content, 36, 512, Str::limit($filterText, 150, ''), 8, 'F1', [0.45, 0.48, 0.54]);

        return 492;
    }

    private function periodDates(array $filters): array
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
            $months[] = Str::lower($this->monthNameFromNumber((int) $cursor->format('n')));
            $cursor->addMonth();
        }

        return array_values(array_unique($months));
    }

    private function monthNameFromNumber(int $month): string
    {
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

    private function periodLabel(array $filters): string
    {
        if (empty($filters['start_month']) && empty($filters['end_month'])) {
            return 'Semua';
        }

        $start = $filters['start_month'] ?? $filters['end_month'];
        $end = $filters['end_month'] ?? $filters['start_month'];

        return $start === $end ? $start : $start.' s/d '.$end;
    }

    private function drawPdfTableHeader(string &$content, int $y, array $columns): void
    {
        $content .= "0.20 0.24 0.32 rg\n36 ".($y - 18)." 770 22 re f\n";

        foreach ($columns as $column) {
            $this->pdfText($content, $column['x'] + 5, $y - 11, $column['label'], 7, 'F2', [1, 1, 1]);
        }
    }

    private function drawPdfTableRow(string &$content, int $y, array $columns, array $values): void
    {
        $content .= "1 1 1 rg\n36 ".($y - 18)." 770 22 re f\n";
        $content .= "0.88 0.90 0.94 RG\n36 ".($y - 18)." 770 22 re S\n";

        foreach ($columns as $index => $column) {
            $value = (string) ($values[$index] ?? '');
            $x = $column['x'] + 5;

            if (($column['align'] ?? null) === 'right') {
                $x = $column['x'] + $column['w'] - 5 - $this->approxTextWidth($value, 7);
            } elseif (($column['align'] ?? null) === 'center') {
                $x = $column['x'] + (($column['w'] - $this->approxTextWidth($value, 7)) / 2);
            }

            $this->pdfText($content, $x, $y - 11, $value, 7, 'F1', [0.18, 0.22, 0.28]);
        }
    }

    private function compilePdf(array $pages): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => null,
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        ];
        $pageReferences = [];
        $objectNumber = 5;

        foreach ($pages as $content) {
            $contentObject = $objectNumber++;
            $pageObject = $objectNumber++;
            $objects[$contentObject] = '<< /Length '.strlen($content)." >>\nstream\n{$content}\nendstream";
            $objects[$pageObject] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentObject} 0 R >>";
            $pageReferences[] = "{$pageObject} 0 R";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageReferences).'] /Count '.count($pageReferences).' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_keys($objects) as $number) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$number]);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function pdfText(string &$content, float $x, float $y, string $text, int $size, string $font, array $rgb): void
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $content .= sprintf("%.2F %.2F %.2F rg\nBT\n/%s %d Tf\n%.2F %.2F Td\n(%s) Tj\nET\n", $rgb[0], $rgb[1], $rgb[2], $font, $size, $x, $y, $text);
    }

    private function approxTextWidth(string $text, int $size): float
    {
        return strlen($text) * $size * 0.48;
    }
}
