<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectManager;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ProjectManagerController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'tab' => 'nullable|in:all,project-team',
            'team' => 'nullable|in:all,with-projects,without-projects',
            'sort' => 'nullable|in:latest,name,projects',
            'view' => 'nullable|in:grid,list',
        ]);

        $search = $filters['search'] ?? null;
        $tab = $filters['tab'] ?? 'all';
        $team = $filters['team'] ?? 'all';
        $sort = $filters['sort'] ?? 'latest';
        $view = $filters['view'] ?? 'grid';

        $managersQuery = ProjectManager::withCount('projects')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($tab === 'project-team', fn ($query) => $query->has('projects'))
            ->when($team === 'with-projects', fn ($query) => $query->has('projects'))
            ->when($team === 'without-projects', fn ($query) => $query->doesntHave('projects'));

        match ($sort) {
            'name' => $managersQuery->orderBy('name'),
            'projects' => $managersQuery->orderByDesc('projects_count')->orderBy('name'),
            default => $managersQuery->latest(),
        };

        return view('project_managers.index', [
            'managers' => $managersQuery->get(),
            'search' => $search,
            'tab' => $tab,
            'team' => $team,
            'sort' => $sort,
            'view' => $view,
            'totalManagers' => ProjectManager::count(),
            'totalAssignedProjects' => ProjectManager::withCount('projects')->get()->sum('projects_count'),
            'totalProjects' => Project::count(),
            'activeProjects' => Project::where('status', 'on-progress')->count(),
            'completedProjects' => Project::where('status', 'selesai')->count(),
            'planningProjects' => Project::where('status', 'planning')->count(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateProjectManager($request);
        $projectManager = ProjectManager::firstMatchingName($data['name']);
        $message = 'Project manager berhasil ditambahkan';

        if ($projectManager === null) {
            $projectManager = ProjectManager::create($data);
        } else {
            $message = 'Project manager sudah ada, proyek diarahkan ke data yang sudah ada';
        }

        $this->assignSelectedProjects($request, $projectManager);

        return redirect()
            ->route('project-managers.index')
            ->with('success', $message);
    }

    public function create()
    {
        return view('project_managers.create', [
            'projects' => $this->projectOptions(),
        ]);
    }

    public function show(Request $request, ProjectManager $projectManager)
    {
        [$filters, $projects] = $this->managerProjects($request, $projectManager);

        return view('project_managers.show', [
            'projectManager' => $projectManager,
            'projects' => $projects,
            'filters' => $filters,
            ...$this->managerTotals($projects),
        ]);
    }

    public function excel(Request $request, ProjectManager $projectManager)
    {
        [$filters, $projects] = $this->managerProjects($request, $projectManager);
        $totals = $this->managerTotals($projects);
        $filename = 'proyek-' . Str::slug($projectManager->name) . '.csv';

        return response()->streamDownload(function () use ($projectManager, $projects, $filters, $totals) {
            $output = fopen('php://output', 'w');

            fwrite($output, "\xEF\xBB\xBF");
            fwrite($output, "sep=;\r\n");

            $this->putCsvRow($output, ['Laporan Project Manager']);
            $this->putCsvRow($output, ['Project Manager', $projectManager->name]);
            $this->putCsvRow($output, ['Periode', $this->periodLabel($filters)]);
            $this->putCsvRow($output, ['Status', $filters['status'] ?: 'Semua']);
            $this->putCsvRow($output, ['Sort', $filters['sort']]);
            $this->putCsvRow($output, []);
            $this->putCsvRow($output, ['Ringkasan']);
            $this->putCsvRow($output, ['Total Proyek', $totals['projectCount']]);
            $this->putCsvRow($output, ['Total Proyek Sebelum Pembayaran', $totals['totalProjectValue']]);
            $this->putCsvRow($output, ['Pembayaran Masuk', $totals['totalPaid']]);
            $this->putCsvRow($output, ['Outstanding', $totals['totalOutstanding']]);
            $this->putCsvRow($output, []);
            $this->putCsvRow($output, ['Daftar Proyek']);
            $this->putCsvRow($output, ['No', 'Client', 'No Penawaran', 'Batch', 'Jenis Pekerjaan', 'Status', 'Total Proyek Sebelum Pembayaran', 'Terbayar', 'Outstanding']);

            foreach ($projects as $index => $project) {
                $this->putCsvRow($output, [
                    $index + 1,
                    $project->client->name ?? $project->project_name,
                    $project->no_penawaran,
                    $project->batch,
                    $this->projectWorkTypeNames($project),
                    $this->statusLabel($project->status),
                    (float) $project->total_project,
                    (float) $project->total_paid,
                    (float) $project->outstanding_balance,
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function pdf(Request $request, ProjectManager $projectManager)
    {
        [$filters, $projects] = $this->managerProjects($request, $projectManager);
        $totals = $this->managerTotals($projects);
        $filename = 'proyek-' . Str::slug($projectManager->name) . '.pdf';

        return response($this->makeProjectsPdf($projectManager, $projects, $filters, $totals), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function sharedPdf(Request $request, ProjectManager $projectManager)
    {
        [$filters, $projects] = $this->managerProjects($request, $projectManager);
        $totals = $this->managerTotals($projects);
        $filename = 'proyek-' . Str::slug($projectManager->name) . '.pdf';

        return response($this->makeProjectsPdf($projectManager, $projects, $filters, $totals), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    public function whatsapp(Request $request, ProjectManager $projectManager)
    {
        $phoneNumber = $this->whatsappNumber($projectManager->phone);

        if (! $phoneNumber) {
            return back()->with('error', 'Nomor WhatsApp project manager belum diisi atau belum valid.');
        }

        [$filters, $projects] = $this->managerProjects($request, $projectManager);
        $totals = $this->managerTotals($projects);
        $pdfUrl = URL::temporarySignedRoute(
            'project-managers.shared-pdf',
            now()->addDays(7),
            array_filter([
                'projectManager' => $projectManager->id,
                'status' => $filters['status'],
                'sort' => $filters['sort'],
                'start_month' => $filters['start_month'],
                'end_month' => $filters['end_month'],
            ], fn ($value) => filled($value))
        );
        $message = $this->whatsappReportMessage($projectManager, $projects, $filters, $totals, $pdfUrl);

        return redirect()->away('https://wa.me/' . $phoneNumber . '?text=' . rawurlencode($message));
    }

    public function edit(ProjectManager $projectManager)
    {
        return view('project_managers.edit', [
            'projectManager' => $projectManager,
            'projects' => $this->projectOptions(),
        ]);
    }

    public function update(Request $request, ProjectManager $projectManager)
    {
        $projectManager->update($this->validateProjectManager($request));
        $this->assignSelectedProjects($request, $projectManager);

        return redirect()
            ->route('project-managers.index')
            ->with('success', 'Project manager berhasil diperbarui');
    }

    public function destroy(ProjectManager $projectManager)
    {
        $projectManager->delete();

        return back()->with('success', 'Project manager berhasil dihapus');
    }

    private function validateProjectManager(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
        ]);
    }

    private function assignSelectedProjects(Request $request, ProjectManager $projectManager): void
    {
        $data = $request->validate([
            'project_ids' => 'nullable|array',
            'project_ids.*' => 'integer|exists:projects,id',
        ]);

        if (! empty($data['project_ids'])) {
            Project::whereIn('id', $data['project_ids'])
                ->update(['project_manager_id' => $projectManager->id]);
        }
    }

    private function projectOptions()
    {
        return Project::with(['client', 'projectManager'])
            ->latest()
            ->get();
    }

    private function managerProjects(Request $request, ProjectManager $projectManager): array
    {
        $filters = $request->validate([
            'status' => 'nullable|in:planning,on-progress,selesai',
            'start_month' => 'nullable|date_format:Y-m|after_or_equal:2025-01',
            'end_month' => 'nullable|date_format:Y-m|after_or_equal:2025-01',
            'sort' => 'nullable|in:client,no_penawaran,newest,oldest,status,total_high,total_low,paid_high,paid_low,outstanding_high,outstanding_low',
        ]);

        $filters = [
            'status' => $filters['status'] ?? null,
            'start_month' => $filters['start_month'] ?? null,
            'end_month' => $filters['end_month'] ?? null,
            'sort' => $filters['sort'] ?? 'client',
        ];
        [$startDate, $endDate] = $this->periodDates($filters);

        $query = $projectManager->projects()
            ->with(['client', 'payments', 'workTypes'])
            ->when($filters['status'], fn ($query, $status) => $query->where('status', $status))
            ->when($startDate && $endDate, fn ($query) => $this->filterProjectsByPeriod($query, $startDate, $endDate));

        match ($filters['sort']) {
            'no_penawaran' => $query->orderBy('no_penawaran')->orderBy('project_name'),
            'newest' => $query->latest('created_at'),
            'oldest' => $query->oldest('created_at'),
            'status' => $query->orderBy('status')->orderBy('project_name'),
            'total_high' => $query->orderByDesc('total_project'),
            'total_low' => $query->orderBy('total_project'),
            default => $query->leftJoin('clients', 'projects.client_id', '=', 'clients.id')
                ->select('projects.*')
                ->orderBy('clients.name')
                ->orderBy('projects.project_name'),
        };

        $projects = $query->get();

        if (in_array($filters['sort'], ['paid_high', 'paid_low', 'outstanding_high', 'outstanding_low'], true)) {
            $projects = match ($filters['sort']) {
                'paid_high' => $projects->sortByDesc(fn ($project) => $project->total_paid)->values(),
                'paid_low' => $projects->sortBy(fn ($project) => $project->total_paid)->values(),
                'outstanding_high' => $projects->sortByDesc(fn ($project) => $project->outstanding_balance)->values(),
                default => $projects->sortBy(fn ($project) => $project->outstanding_balance)->values(),
            };
        }

        return [$filters, $projects];
    }

    private function managerTotals($projects): array
    {
        return [
            'projectCount' => $projects->count(),
            'totalProjectValue' => (float) $projects->sum('total_project'),
            'totalPaid' => (float) $projects->sum(fn ($project) => $project->total_paid),
            'totalOutstanding' => (float) $projects->sum(fn ($project) => $project->outstanding_balance),
        ];
    }

    private function whatsappNumber(?string $phone): ?string
    {
        $number = preg_replace('/\D+/', '', (string) $phone);

        if ($number === '') {
            return null;
        }

        if (str_starts_with($number, '0')) {
            $number = '62' . substr($number, 1);
        } elseif (str_starts_with($number, '8')) {
            $number = '62' . $number;
        }

        return strlen($number) >= 10 ? $number : null;
    }

    private function whatsappReportMessage(ProjectManager $projectManager, $projects, array $filters, array $totals, string $pdfUrl): string
    {
        $lines = [
            'Halo ' . $projectManager->name . ',',
            '',
            'Berikut laporan proyek kamu dari Chelatama Perkasa:',
            'Periode: ' . $this->periodLabel($filters),
            'Status: ' . ($filters['status'] ? $this->statusLabel($filters['status']) : 'Semua'),
            'Total proyek: ' . number_format($totals['projectCount']),
            'Total proyek sebelum pembayaran: ' . $this->money($totals['totalProjectValue']),
            'Pembayaran masuk: ' . $this->money($totals['totalPaid']),
            'Outstanding: ' . $this->money($totals['totalOutstanding']),
            '',
            'PDF laporan: ' . $pdfUrl,
            'Link PDF berlaku 7 hari.',
            '',
            'Daftar proyek:',
        ];

        foreach ($projects->take(20) as $index => $project) {
            $lines[] = ($index + 1) . '. ' . ($project->client->name ?? $project->project_name)
                . ' - ' . $this->statusLabel($project->status)
                . ' - Nilai ' . $this->money((float) $project->total_project)
                . ' - Outstanding ' . $this->money((float) $project->outstanding_balance);
        }

        if ($projects->count() > 20) {
            $lines[] = '+ ' . number_format($projects->count() - 20) . ' proyek lainnya.';
        }

        $lines[] = '';
        $lines[] = 'Detail lengkap ada di PDF laporan di atas.';

        return implode("\n", $lines);
    }

    private function putCsvRow($output, array $row): void
    {
        fputcsv($output, $row, ';', '"', '\\', "\r\n");
    }

    private function statusLabel(?string $status): string
    {
        return match ($status) {
            'selesai' => 'Done',
            'on-progress' => 'On Progress',
            default => 'Planning',
        };
    }

    private function projectWorkTypeNames(Project $project): string
    {
        $names = $project->workTypes->pluck('name')->filter()->implode(', ');

        return $names !== '' ? $names : ($project->jenis_pekerjaan ?? '-');
    }

    private function money(float $value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }

    private function makeProjectsPdf(ProjectManager $projectManager, $projects, array $filters, array $totals): string
    {
        $pages = [];
        $content = '';
        $y = $this->startPdfPage($content, $projectManager, $filters);

        $this->drawSummaryCards($content, $y, $totals);
        $y -= 92;
        $this->drawSectionTitle($content, $y, 'Daftar Client dan Proyek');
        $y -= 24;

        $columns = [
            ['label' => 'No', 'x' => 36, 'w' => 28, 'align' => 'center'],
            ['label' => 'Client', 'x' => 64, 'w' => 156],
            ['label' => 'Penawaran', 'x' => 220, 'w' => 92],
            ['label' => 'Jenis', 'x' => 312, 'w' => 136],
            ['label' => 'Status', 'x' => 448, 'w' => 68],
            ['label' => 'Nilai', 'x' => 516, 'w' => 96, 'align' => 'right'],
            ['label' => 'Terbayar', 'x' => 612, 'w' => 96, 'align' => 'right'],
            ['label' => 'Outstanding', 'x' => 708, 'w' => 98, 'align' => 'right'],
        ];

        $this->drawTableHeader($content, $y, $columns);
        $y -= 22;

        if ($projects->isEmpty()) {
            $this->drawEmptyRow($content, $y, 'Belum ada proyek untuk project manager ini.', 770);
        }

        foreach ($projects as $index => $project) {
            if ($y < 92) {
                $pages[] = $content;
                $content = '';
                $y = $this->startPdfPage($content, $projectManager, $filters);
                $this->drawSectionTitle($content, $y, 'Daftar Client dan Proyek');
                $y -= 24;
                $this->drawTableHeader($content, $y, $columns);
                $y -= 22;
            }

            $this->drawTableRow($content, $y, $columns, [
                $index + 1,
                Str::limit($project->client->name ?? $project->project_name, 32, ''),
                Str::limit($project->no_penawaran ?? '-', 18, ''),
                Str::limit($this->projectWorkTypeNames($project), 28, ''),
                $this->statusLabel($project->status),
                $this->money((float) $project->total_project),
                $this->money((float) $project->total_paid),
                $this->money((float) $project->outstanding_balance),
            ]);
            $y -= 22;
        }

        $pages[] = $content;

        return $this->compilePdf($pages);
    }

    private function compilePdf(array $pages): string
    {
        $objects = [];
        $pagesKids = [];
        $fontObject = 3;
        $boldFontObject = 4;

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = null;
        $objects[$fontObject] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[$boldFontObject] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $objectNumber = 5;
        foreach ($pages as $content) {
            $contentObject = $objectNumber++;
            $pageObject = $objectNumber++;
            $objects[$contentObject] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
            $objects[$pageObject] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 {$fontObject} 0 R /F2 {$boldFontObject} 0 R >> >> /Contents {$contentObject} 0 R >>";
            $pagesKids[] = "{$pageObject} 0 R";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pagesKids) . '] /Count ' . count($pagesKids) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        foreach (array_keys($objects) as $number) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$number]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function startPdfPage(string &$content, ProjectManager $projectManager, array $filters): int
    {
        $content .= "0.96 0.98 1 rg\n0 0 842 595 re f\n";
        $content .= "0.37 0.47 0.87 rg\n36 526 770 1.5 re f\n";
        $this->pdfText($content, 36, 556, 'Chela Tama Perkasa', 18, 'F2', [0.18, 0.22, 0.28]);
        $this->pdfText($content, 36, 540, 'Laporan Project Manager', 9, 'F1', [0.45, 0.48, 0.54]);
        $this->pdfText($content, 610, 556, 'Project Manager', 8, 'F2', [0.45, 0.48, 0.54]);
        $this->pdfText($content, 610, 540, $projectManager->name, 10, 'F2', [0.18, 0.22, 0.28]);
        $this->pdfText($content, 36, 512, 'Filter: Periode ' . $this->periodLabel($filters) . ' | Status ' . ($filters['status'] ?: 'Semua') . ' | Sort ' . $filters['sort'], 8, 'F1', [0.45, 0.48, 0.54]);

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

    private function drawSummaryCards(string &$content, int $y, array $totals): void
    {
        $cards = [
            ['Total Proyek', number_format($totals['projectCount'])],
            ['Total Sblm Bayar', $this->money($totals['totalProjectValue'])],
            ['Pembayaran Masuk', $this->money($totals['totalPaid'])],
            ['Outstanding', $this->money($totals['totalOutstanding'])],
        ];

        foreach ($cards as $index => [$label, $value]) {
            $x = 36 + ($index * 192);
            $content .= "1 1 1 rg\n{$x} " . ($y - 58) . " 176 58 re f\n";
            $content .= "0.86 0.89 0.96 RG\n{$x} " . ($y - 58) . " 176 58 re S\n";
            $this->pdfText($content, $x + 14, $y - 22, $label, 8, 'F2', [0.45, 0.48, 0.54]);
            $this->pdfText($content, $x + 14, $y - 44, $value, 13, 'F2', [0.18, 0.22, 0.28]);
        }
    }

    private function drawSectionTitle(string &$content, int $y, string $title): void
    {
        $this->pdfText($content, 36, $y, $title, 13, 'F2', [0.18, 0.22, 0.28]);
        $content .= "0.37 0.47 0.87 rg\n36 " . ($y - 8) . " 72 2 re f\n";
    }

    private function drawTableHeader(string &$content, int $y, array $columns): void
    {
        $left = $columns[0]['x'];
        $right = end($columns)['x'] + end($columns)['w'];
        $content .= "0.20 0.24 0.32 rg\n{$left} " . ($y - 18) . ' ' . ($right - $left) . " 22 re f\n";

        foreach ($columns as $column) {
            $this->pdfText($content, $column['x'] + 5, $y - 11, $column['label'], 7, 'F2', [1, 1, 1]);
        }
    }

    private function drawTableRow(string &$content, int $y, array $columns, array $values): void
    {
        $left = $columns[0]['x'];
        $right = end($columns)['x'] + end($columns)['w'];
        $content .= "1 1 1 rg\n{$left} " . ($y - 18) . ' ' . ($right - $left) . " 22 re f\n";
        $content .= "0.88 0.90 0.94 RG\n{$left} " . ($y - 18) . ' ' . ($right - $left) . " 22 re S\n";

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

    private function drawEmptyRow(string &$content, int $y, string $message, int $width): void
    {
        $content .= "1 1 1 rg\n36 " . ($y - 18) . " {$width} 22 re f\n";
        $content .= "0.88 0.90 0.94 RG\n36 " . ($y - 18) . " {$width} 22 re S\n";
        $this->pdfText($content, 46, $y - 11, $message, 8, 'F1', [0.45, 0.48, 0.54]);
    }

    private function pdfText(string &$content, float $x, float $y, string $text, int $size = 9, string $font = 'F1', array $rgb = [0, 0, 0]): void
    {
        $text = $this->escapePdfText($this->pdfSafeText($text));
        $content .= sprintf("%.2F %.2F %.2F rg\nBT\n/%s %d Tf\n%.2F %.2F Td\n(%s) Tj\nET\n", $rgb[0], $rgb[1], $rgb[2], $font, $size, $x, $y, $text);
    }

    private function approxTextWidth(string $text, int $size): float
    {
        return strlen($this->pdfSafeText($text)) * $size * 0.48;
    }

    private function pdfSafeText(string $text): string
    {
        return str_replace(['–', '—', '“', '”', '’'], ['-', '-', '"', '"', "'"], $text);
    }

    private function escapePdfText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
