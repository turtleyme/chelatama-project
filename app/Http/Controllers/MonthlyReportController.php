<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectManager;
use App\Models\ProjectMonthlyCapital;
use App\Models\WorkType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MonthlyReportController extends Controller
{
    public function index(Request $request)
    {
        [$filters, $startDate, $endDate] = $this->reportFilters($request);
        $report = $this->buildReport($filters, $startDate, $endDate);

        return view('reports.monthly', [
            ...$report,
            'filters' => $filters,
            'month' => $filters['month'],
            'startDate' => $startDate,
            'endDate' => $endDate,
            'projectManagers' => $this->reportProjectManagers($report, $filters),
            'jobTypes' => WorkType::orderBy('category')->orderBy('name')->pluck('name'),
        ]);
    }

    public function csv(Request $request)
    {
        [$filters, $startDate, $endDate] = $this->reportFilters($request);
        $report = $this->buildReport($filters, $startDate, $endDate);
        $filename = 'laporan-bulanan-' . $filters['start_month'] . '-sd-' . $filters['end_month'] . '.csv';

        return response()->streamDownload(function () use ($report, $filters, $startDate, $endDate) {
            $output = fopen('php://output', 'w');

            fwrite($output, "\xEF\xBB\xBF");
            fwrite($output, "sep=;\r\n");

            $this->putCsvRow($output, ['Laporan Bulanan Chelatama Perkasa']);
            $this->putCsvRow($output, ['Periode', $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
            $this->putCsvRow($output, ['Project Manager', $this->selectedManagerNames($report)]);
            $this->putCsvRow($output, ['Jenis Pekerjaan', $filters['jenis_pekerjaan'] ?: 'Semua']);
            $this->putCsvRow($output, ['Status', $filters['status'] ?: 'Semua']);
            $this->putCsvRow($output, ['Sort', $filters['sort']]);
            $this->putCsvRow($output, []);
            $this->putCsvRow($output, ['Ringkasan']);
            $this->putCsvRow($output, ['Total Proyek', $report['projectCount']]);
            $this->putCsvRow($output, ['Total Proyek Sebelum Pembayaran', $report['totalProjectValue']]);
            $this->putCsvRow($output, ['Pembayaran Masuk', $report['totalPaid']]);
            $this->putCsvRow($output, ['Modal', $report['totalCapital']]);
            $this->putCsvRow($output, ['Laba', $report['totalProfit']]);
            $this->putCsvRow($output, ['Outstanding', $report['totalOutstanding']]);
            $this->putCsvRow($output, []);
            $this->putCsvRow($output, ['Rekap Project Manager']);
            $this->putCsvRow($output, ['Project Manager', 'Jumlah Proyek', 'Total Proyek Sebelum Pembayaran', 'Pembayaran Masuk', 'Modal', 'Laba', 'Outstanding']);

            foreach ($report['managerSummaries'] as $summary) {
                $this->putCsvRow($output, [
                    $summary['name'],
                    $summary['project_count'],
                    $summary['total_project'],
                    $summary['total_paid'],
                    $summary['total_capital'],
                    $summary['total_profit'],
                    $summary['total_outstanding'],
                ]);
            }

            $this->putCsvRow($output, []);

            $this->putCsvRow($output, ['Daftar Proyek']);
            $this->putCsvRow($output, ['No', 'No Penawaran', 'Client', 'Batch', 'Project Manager', 'Jenis Pekerjaan', 'Status', 'Tanggal DP', 'Tanggal Pelunasan', 'Total Proyek Sebelum Pembayaran', 'Terbayar', 'Outstanding']);

            foreach ($report['projects'] as $index => $project) {
                $this->putCsvRow($output, [
                    $index + 1,
                    $project->no_penawaran,
                    $project->client->name ?? $project->project_name,
                    $project->batch,
                    $project->projectManager->name ?? '',
                    $this->projectWorkTypeNames($project),
                    $this->statusLabel($project->status),
                    $project->start_date?->format('Y-m-d'),
                    $project->end_date?->format('Y-m-d'),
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

    public function pdf(Request $request)
    {
        [$filters, $startDate, $endDate] = $this->reportFilters($request);
        $report = $this->buildReport($filters, $startDate, $endDate);
        $filename = 'laporan-bulanan-' . $filters['start_month'] . '-sd-' . $filters['end_month'] . '.pdf';

        return response($this->makeProfessionalPdf($report, $filters, $startDate, $endDate), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function reportFilters(Request $request): array
    {
        if (! $request->has('project_manager_ids') && $request->filled('project_manager_id')) {
            $request->merge(['project_manager_ids' => [$request->input('project_manager_id')]]);
        }

        $data = $request->validate([
            'month' => 'nullable|date_format:Y-m|after_or_equal:2025-01',
            'start_month' => 'nullable|date_format:Y-m|after_or_equal:2025-01',
            'end_month' => 'nullable|date_format:Y-m|after_or_equal:2025-01',
            'project_manager_id' => 'nullable|exists:project_managers,id',
            'project_manager_ids' => 'nullable|array|max:2',
            'project_manager_ids.*' => 'nullable|distinct|exists:project_managers,id',
            'jenis_pekerjaan' => 'nullable|string|max:255',
            'status' => 'nullable|in:planning,on-progress,selesai',
            'sort' => 'nullable|in:client,no_penawaran,newest,oldest,project_manager,jenis_pekerjaan,batch,status,total_high,total_low,paid_high,paid_low,outstanding_high,outstanding_low',
        ]);

        $startMonth = $data['start_month'] ?? ($data['month'] ?? now()->format('Y-m'));
        $endMonth = $data['end_month'] ?? ($data['month'] ?? $startMonth);
        $startDate = Carbon::createFromFormat('Y-m-d', $startMonth . '-01')->startOfMonth();
        $endDate = Carbon::createFromFormat('Y-m-d', $endMonth . '-01')->endOfMonth();

        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfMonth(), $startDate->copy()->endOfMonth()];
            [$startMonth, $endMonth] = [$endMonth, $startMonth];
        }

        $filters = [
            'month' => $startMonth,
            'start_month' => $startMonth,
            'end_month' => $endMonth,
            'project_manager_ids' => collect($data['project_manager_ids'] ?? [])->filter()->map(fn ($id) => (int) $id)->values()->all(),
            'jenis_pekerjaan' => $data['jenis_pekerjaan'] ?? null,
            'status' => $data['status'] ?? null,
            'sort' => $data['sort'] ?? 'client',
        ];

        return [$filters, $startDate, $endDate];
    }

    private function buildReport(array $filters, Carbon $startDate, Carbon $endDate): array
    {
        $projectsQuery = Project::with(['client', 'projectManager', 'payments', 'workTypes'])
            ->where(function ($query) use ($startDate, $endDate) {
                $query->where(function ($query) use ($startDate, $endDate) {
                    foreach ($this->monthYearPairsBetween($startDate, $endDate) as $pair) {
                        $query->orWhere(function ($query) use ($pair) {
                            $query->whereRaw('LOWER(TRIM(projects.bulan)) = ?', [Str::lower($pair['month'])])
                                ->where('projects.tahun', $pair['year']);
                        });
                    }
                })
                    ->orWhereBetween('projects.start_date', [$startDate, $endDate])
                    ->orWhereBetween('projects.end_date', [$startDate, $endDate])
                    ->orWhereHas('payments', fn ($query) => $query->whereBetween('payment_date', [$startDate, $endDate]))
                    ->orWhere(function ($query) use ($startDate, $endDate) {
                        $query->whereNull('projects.start_date')
                            ->whereNull('projects.end_date')
                            ->whereIn(DB::raw('LOWER(TRIM(projects.bulan))'), $this->monthNamesBetween($startDate, $endDate)->map(fn ($month) => Str::lower($month))->all());
                    });
            })
            ->when($filters['project_manager_ids'], fn ($query, $managerIds) => $query->whereIn('project_manager_id', $managerIds))
            ->when($filters['jenis_pekerjaan'], function ($query, $jenisPekerjaan) {
                $query->where(function ($query) use ($jenisPekerjaan) {
                    $query->whereHas('workTypes', fn ($query) => $query->where('name', $jenisPekerjaan))
                        ->orWhere('jenis_pekerjaan', $jenisPekerjaan);
                });
            })
            ->when($filters['status'], fn ($query, $status) => $query->where('status', $status));

        match ($filters['sort']) {
            'project_manager' => $projectsQuery->join('project_managers', 'projects.project_manager_id', '=', 'project_managers.id')
                ->leftJoin('clients', 'projects.client_id', '=', 'clients.id')
                ->select('projects.*')
                ->orderBy('project_managers.name')
                ->orderBy('clients.name')
                ->orderBy('projects.project_name'),
            'no_penawaran' => $projectsQuery->orderBy('no_penawaran')->orderBy('project_name'),
            'newest' => $projectsQuery->latest('created_at'),
            'oldest' => $projectsQuery->oldest('created_at'),
            'jenis_pekerjaan' => $projectsQuery->orderBy('project_name'),
            'batch' => $projectsQuery->orderBy('batch')->orderBy('project_name'),
            'status' => $projectsQuery->orderBy('status')->orderBy('project_name'),
            'total_high' => $projectsQuery->orderByDesc('total_project'),
            'total_low' => $projectsQuery->orderBy('total_project'),
            default => $projectsQuery->orderBy('project_name'),
        };

        $projects = $projectsQuery->get();
        $projects = $projects
            ->filter(fn ($project) => Carbon::createFromFormat('Y-m-d', $this->projectReportMonthKey($project, $startDate, $endDate).'-01')->startOfMonth()->betweenIncluded($startDate->copy()->startOfMonth(), $endDate->copy()->startOfMonth()))
            ->values();

        if (in_array($filters['sort'], ['jenis_pekerjaan', 'paid_high', 'paid_low', 'outstanding_high', 'outstanding_low'], true)) {
            $projects = match ($filters['sort']) {
                'jenis_pekerjaan' => $projects->sortBy(fn ($project) => $this->projectWorkTypeNames($project))->values(),
                'paid_high' => $projects->sortByDesc(fn ($project) => $project->total_paid)->values(),
                'paid_low' => $projects->sortBy(fn ($project) => $project->total_paid)->values(),
                'outstanding_high' => $projects->sortByDesc(fn ($project) => $project->outstanding_balance)->values(),
                default => $projects->sortBy(fn ($project) => $project->outstanding_balance)->values(),
            };
        }

        $payments = Payment::with(['project.client', 'project.workTypes'])
            ->whereIn('project_id', $projects->pluck('id'))
            ->orderBy('payment_date')
            ->get();

        $capitals = ProjectMonthlyCapital::query()
            ->where(function ($query) use ($startDate, $endDate) {
                foreach ($this->monthYearPairsBetween($startDate, $endDate) as $pair) {
                    $query->orWhere(function ($query) use ($pair) {
                        $query->whereRaw('LOWER(TRIM(bulan)) = ?', [Str::lower($pair['month'])])
                            ->where('tahun', $pair['year']);
                    });
                }
            })
            ->when($filters['project_manager_ids'], fn ($query, $managerIds) => $query->whereIn('project_manager_id', $managerIds))
            ->get();

        $totalCapital = (float) $capitals->sum('amount');
        $totalPaid = (float) $payments->sum('amount');

        return [
            'projects' => $projects,
            'payments' => $payments,
            'selectedManagers' => ProjectManager::whereIn('id', $filters['project_manager_ids'])->orderBy('name')->get(),
            'selectedManager' => count($filters['project_manager_ids']) === 1 ? ProjectManager::find($filters['project_manager_ids'][0]) : null,
            'managerSummaries' => $this->managerSummaries($projects, $payments, $capitals),
            'monthlySummaries' => $this->monthlySummaries($projects, $payments, $capitals, $startDate, $endDate),
            'projectCount' => $projects->count(),
            'totalProjectValue' => (float) $projects->sum('total_project'),
            'totalPaid' => $totalPaid,
            'totalCapital' => $totalCapital,
            'totalProfit' => (float) $projects->sum('total_project') - $totalCapital,
            'totalOutstanding' => (float) $projects->sum(fn ($project) => $project->outstanding_balance),
        ];
    }

    private function reportProjectManagers(array $report, array $filters)
    {
        return ProjectManager::orderBy('name')->get();
    }

    private function selectedManagerNames(array $report): string
    {
        $names = $report['selectedManagers']->pluck('name')->implode(' & ');

        return $names !== '' ? $names : 'Semua';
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

    private function monthNamesBetween(Carbon $startDate, Carbon $endDate)
    {
        $months = collect();
        $cursor = $startDate->copy()->startOfMonth();
        $lastMonth = $endDate->copy()->startOfMonth();

        while ($cursor->lte($lastMonth)) {
            $months->push($this->monthNameFromNumber((int) $cursor->format('n')));
            $cursor->addMonth();
        }

        return $months->unique()->values();
    }

    private function monthYearPairsBetween(Carbon $startDate, Carbon $endDate): array
    {
        $pairs = [];
        $cursor = $startDate->copy()->startOfMonth();
        $lastMonth = $endDate->copy()->startOfMonth();

        while ($cursor->lte($lastMonth)) {
            $pairs[] = [
                'month' => $this->monthNameFromNumber((int) $cursor->format('n')),
                'year' => (int) $cursor->format('Y'),
            ];
            $cursor->addMonth();
        }

        return $pairs;
    }

    private function makeProfessionalPdf(array $report, array $filters, Carbon $startDate, Carbon $endDate): string
    {
        $pages = [];
        $content = '';
        $y = $this->startPdfPage($content, $startDate, $endDate, $report, $filters);

        $this->drawSummaryCards($content, $y, $report);
        $y -= 92;
        $this->drawSectionTitle($content, $y, 'Rekap Project Manager');
        $y -= 24;

        $managerColumns = [
            ['label' => 'Project Manager', 'x' => 36, 'w' => 170],
            ['label' => 'Proyek', 'x' => 206, 'w' => 60, 'align' => 'center'],
            ['label' => 'Total', 'x' => 266, 'w' => 108, 'align' => 'right'],
            ['label' => 'Terbayar', 'x' => 374, 'w' => 108, 'align' => 'right'],
            ['label' => 'Modal', 'x' => 482, 'w' => 108, 'align' => 'right'],
            ['label' => 'Laba', 'x' => 590, 'w' => 108, 'align' => 'right'],
            ['label' => 'Outstanding', 'x' => 698, 'w' => 108, 'align' => 'right'],
        ];

        $this->drawTableHeader($content, $y, $managerColumns);
        $y -= 22;

        if ($report['managerSummaries']->isEmpty()) {
            $this->drawEmptyRow($content, $y, 'Belum ada proyek untuk direkap pada periode ini.', 770);
            $y -= 22;
        }

        foreach ($report['managerSummaries'] as $summary) {
            if ($y < 92) {
                $pages[] = $content;
                $content = '';
                $y = $this->startPdfPage($content, $startDate, $endDate, $report, $filters);
                $this->drawSectionTitle($content, $y, 'Rekap Project Manager');
                $y -= 24;
                $this->drawTableHeader($content, $y, $managerColumns);
                $y -= 22;
            }

            $this->drawTableRow($content, $y, $managerColumns, [
                Str::limit($summary['name'], 38, ''),
                number_format($summary['project_count']),
                $this->money((float) $summary['total_project']),
                $this->money((float) $summary['total_paid']),
                $this->money((float) $summary['total_capital']),
                $this->money((float) $summary['total_profit']),
                $this->money((float) $summary['total_outstanding']),
            ]);
            $y -= 22;
        }

        $y -= 18;
        if ($y < 116) {
            $pages[] = $content;
            $content = '';
            $y = $this->startPdfPage($content, $startDate, $endDate, $report, $filters);
        }

        $this->drawSectionTitle($content, $y, 'Daftar Proyek');
        $y -= 24;

        // Keep the full table inside the 770pt printable landscape area.
        // Projects are rendered on a separate page for each project manager,
        // so repeating the PM in every row would only make the table busier.
        $projectColumns = [
            ['label' => 'No', 'x' => 36, 'w' => 24, 'align' => 'center'],
            ['label' => 'No Penawaran', 'x' => 60, 'w' => 102],
            ['label' => 'Client', 'x' => 162, 'w' => 124],
            ['label' => 'Proyek', 'x' => 286, 'w' => 112],
            ['label' => 'Jenis', 'x' => 398, 'w' => 106],
            ['label' => 'B', 'x' => 504, 'w' => 24, 'align' => 'center'],
            ['label' => 'Nilai', 'x' => 528, 'w' => 84, 'align' => 'right'],
            ['label' => 'Terbayar', 'x' => 612, 'w' => 84, 'align' => 'right'],
            ['label' => 'Sisa', 'x' => 696, 'w' => 110, 'align' => 'right'],
        ];

        if ($report['monthlySummaries']->every(fn ($summary) => $summary['projects']->isEmpty())) {
            $this->drawEmptyRow($content, $y, 'Belum ada proyek pada periode ini.', 770);
            $y -= 22;
        }

        foreach ($report['monthlySummaries'] as $summary) {
            if ($summary['projects']->isEmpty()) {
                continue;
            }

            $projectsByManager = $summary['projects']
                ->groupBy(fn ($project) => $project->project_manager_id ?: 0)
                ->sortBy(fn ($projects) => $projects->first()->projectManager->name ?? 'Tanpa PM');

            foreach ($projectsByManager as $managerProjects) {
                // A project manager always starts on a fresh page. This keeps
                // one PM's projects from being visually mixed with another.
                $pages[] = $content;
                $content = '';
                $y = $this->startPdfPage($content, $startDate, $endDate, $report, $filters);

                $managerName = $managerProjects->first()->projectManager->name ?? 'Tanpa PM';
                $this->drawSectionTitle($content, $y, 'Daftar Proyek - ' . $summary['label']);
                $y -= 24;
                $this->drawSectionTitle($content, $y, 'PM: ' . $managerName);
                $y -= 24;
                $this->drawTableHeader($content, $y, $projectColumns);
                $y -= 22;

                foreach ($managerProjects->values() as $index => $project) {
                    if ($y < 92) {
                        $pages[] = $content;
                        $content = '';
                        $y = $this->startPdfPage($content, $startDate, $endDate, $report, $filters);
                        $this->drawSectionTitle($content, $y, $summary['label'] . ' - PM: ' . $managerName);
                        $y -= 24;
                        $this->drawTableHeader($content, $y, $projectColumns);
                        $y -= 22;
                    }

                    $this->drawTableRow($content, $y, $projectColumns, [
                        $index + 1,
                        Str::limit($project->no_penawaran ?: '-', 23, ''),
                        Str::limit($project->client->name ?? $project->project_name, 26, ''),
                        Str::limit($project->project_name ?: ($project->lokasi ?: '-'), 23, ''),
                        Str::limit($this->projectWorkTypeNames($project), 23, ''),
                        $project->batch ?? 1,
                        $this->money((float) $project->total_project),
                        $this->money((float) $project->total_paid),
                        $this->money((float) $project->outstanding_balance),
                    ]);
                    $y -= 22;
                }

                $y -= 14;
            }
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

    private function startPdfPage(string &$content, Carbon $startDate, Carbon $endDate, array $report, array $filters): int
    {
        $content .= "0.96 0.98 1 rg\n0 0 842 595 re f\n";
        $content .= "0.37 0.47 0.87 rg\n36 526 770 1.5 re f\n";
        $content .= "0.93 0.95 1 rg\n36 536 46 34 re f\n";
        $this->pdfText($content, 48, 548, 'CTP', 13, 'F2', [0.37, 0.47, 0.87]);
        $this->pdfText($content, 96, 556, 'Chela Tama Perkasa', 18, 'F2', [0.18, 0.22, 0.28]);
        $this->pdfText($content, 96, 540, 'Laporan Bulanan Proyek dan Pembayaran', 9, 'F1', [0.45, 0.48, 0.54]);
        $this->pdfText($content, 610, 556, 'Periode', 8, 'F2', [0.45, 0.48, 0.54]);
        $this->pdfText($content, 610, 540, $startDate->format('d/m/Y') . ' - ' . $endDate->format('d/m/Y'), 10, 'F2', [0.18, 0.22, 0.28]);
        $this->pdfText($content, 36, 512, 'Filter: PM ' . $this->selectedManagerNames($report) . ' | Jenis ' . ($filters['jenis_pekerjaan'] ?: 'Semua') . ' | Status ' . ($filters['status'] ?: 'Semua') . ' | Sort ' . $filters['sort'], 8, 'F1', [0.45, 0.48, 0.54]);

        return 492;
    }

    private function drawSummaryCards(string &$content, int $y, array $report): void
    {
        $cards = [
            ['Total Proyek', number_format($report['projectCount'])],
            ['Total Sblm Bayar', $this->money($report['totalProjectValue'])],
            ['Pembayaran Masuk', $this->money($report['totalPaid'])],
            ['Modal', $this->money($report['totalCapital'])],
            ['Laba', $this->money($report['totalProfit'])],
            ['Outstanding', $this->money($report['totalOutstanding'])],
        ];

        foreach ($cards as $index => [$label, $value]) {
            $x = 36 + ($index * 128);
            $content .= "1 1 1 rg\n{$x} " . ($y - 58) . " 118 58 re f\n";
            $content .= "0.86 0.89 0.96 RG\n{$x} " . ($y - 58) . " 118 58 re S\n";
            $this->pdfText($content, $x + 8, $y - 22, $label, 7, 'F2', [0.45, 0.48, 0.54]);
            $this->pdfText($content, $x + 8, $y - 44, $value, 9, 'F2', [0.18, 0.22, 0.28]);
        }
    }

    private function drawMonthSummaryHeader(string &$content, int $y, array $summary): void
    {
        $content .= "0.93 0.95 1 rg\n36 " . ($y - 46) . " 770 48 re f\n";
        $content .= "0.80 0.84 0.96 RG\n36 " . ($y - 46) . " 770 48 re S\n";
        $this->pdfText($content, 48, $y - 15, $summary['label'], 11, 'F2', [0.18, 0.22, 0.28]);
        $this->pdfText($content, 730, $y - 15, number_format($summary['project_count']) . ' proyek', 8, 'F2', [0.37, 0.47, 0.87]);

        $metrics = [
            ['Total', $this->money((float) $summary['total_project'])],
            ['Uang Masuk', $this->money((float) $summary['total_paid'])],
            ['Modal', $this->money((float) $summary['total_capital'])],
            ['Laba', $this->money((float) $summary['total_profit'])],
            ['Outstanding', $this->money((float) $summary['total_outstanding'])],
        ];

        foreach ($metrics as $index => [$label, $value]) {
            $x = 48 + ($index * 150);

            if ($index > 0) {
                $dividerX = $x - 10;
                $content .= "0.80 0.84 0.96 RG\n{$dividerX} " . ($y - 40) . " 0 16 re S\n";
            }

            $this->pdfText($content, $x, $y - 34, $label . ' ' . $value, 7, 'F2', [0.37, 0.47, 0.87]);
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
            $x = $column['x'] + 5;

            if (($column['align'] ?? null) === 'right') {
                $x = $column['x'] + $column['w'] - 5 - $this->approxTextWidth($column['label'], 7);
            } elseif (($column['align'] ?? null) === 'center') {
                $x = $column['x'] + (($column['w'] - $this->approxTextWidth($column['label'], 7)) / 2);
            }

            $this->pdfText($content, $x, $y - 11, $column['label'], 7, 'F2', [1, 1, 1]);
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

    private function money(float $value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }

    private function projectWorkTypeNames(Project $project): string
    {
        $names = $project->workTypes->pluck('name')->filter()->implode(', ');

        return $names !== '' ? $names : ($project->jenis_pekerjaan ?? '-');
    }

    private function managerSummaries($projects, $payments, $capitals)
    {
        $paidByManager = $payments
            ->groupBy(fn ($payment) => $payment->project?->project_manager_id ?: 0)
            ->map(fn ($managerPayments) => (float) $managerPayments->sum('amount'));
        $capitalByManager = $capitals
            ->groupBy(fn ($capital) => $capital->project_manager_id ?: 0)
            ->map(fn ($managerCapitals) => (float) $managerCapitals->sum('amount'));

        return $projects
            ->groupBy(fn ($project) => $project->project_manager_id ?: 0)
            ->map(function ($managerProjects, $managerId) use ($paidByManager, $capitalByManager) {
                $firstProject = $managerProjects->first();
                $totalPaid = (float) ($paidByManager[$managerId] ?? 0);
                $totalCapital = (float) ($capitalByManager[$managerId] ?? 0);
                $totalProject = (float) $managerProjects->sum('total_project');

                return [
                    'id' => (int) $managerId,
                    'name' => $firstProject->projectManager->name ?? 'Tanpa PM',
                    'project_count' => $managerProjects->count(),
                    'total_project' => $totalProject,
                    'total_paid' => $totalPaid,
                    'total_capital' => $totalCapital,
                    'total_profit' => $totalProject - $totalCapital,
                    'total_outstanding' => (float) $managerProjects->sum(fn ($project) => $project->outstanding_balance),
                ];
            })
            ->sortBy('name')
            ->values();
    }

    private function monthlySummaries($projects, $payments, $capitals, Carbon $startDate, Carbon $endDate)
    {
        $paidByProject = $payments
            ->groupBy('project_id')
            ->map(fn ($projectPayments) => (float) $projectPayments->sum('amount'));

        $projectsByMonth = $projects->groupBy(fn ($project) => $this->projectReportMonthKey($project, $startDate, $endDate));
        $capitalByMonth = $capitals->groupBy(fn ($capital) => sprintf('%04d-%02d', $capital->tahun, $this->monthNumberFromName($capital->bulan) ?? 0));
        $cursor = $startDate->copy()->startOfMonth();
        $lastMonth = $endDate->copy()->startOfMonth();
        $summaries = collect();

        while ($cursor->lte($lastMonth)) {
            $key = $cursor->format('Y-m');
            $monthProjects = $projectsByMonth->get($key, collect())->values();
            $totalPaid = (float) $monthProjects->sum(fn ($project) => $paidByProject[$project->id] ?? 0);
            $totalCapital = (float) $capitalByMonth->get($key, collect())->sum('amount');
            $totalProject = (float) $monthProjects->sum('total_project');

            $summaries->push([
                'key' => $key,
                'label' => $this->monthNameFromNumber((int) $cursor->format('n')) . ' ' . $cursor->format('Y'),
                'projects' => $monthProjects,
                'project_count' => $monthProjects->count(),
                'total_project' => $totalProject,
                'total_paid' => $totalPaid,
                'total_capital' => $totalCapital,
                'total_profit' => $totalProject - $totalCapital,
                'total_outstanding' => (float) $monthProjects->sum(fn ($project) => $project->outstanding_balance),
            ]);

            $cursor->addMonth();
        }

        return $summaries;
    }

    private function projectReportMonthKey(Project $project, Carbon $startDate, Carbon $endDate): string
    {
        $projectMonth = Str::lower(trim((string) $project->bulan));

        if ($projectMonth !== '') {
            $month = $this->monthNumberFromName($projectMonth);

            if ($month !== null) {
                $year = $project->tahun
                    ?? $project->start_date?->year
                    ?? $project->end_date?->year
                    ?? $project->payments->first(fn ($payment) => $payment->payment_date)?->payment_date?->year
                    ?? $startDate->year;

                return Carbon::create((int) $year, $month, 1)->format('Y-m');
            }
        }

        foreach ([$project->start_date, $project->end_date] as $date) {
            if ($date && $date->betweenIncluded($startDate, $endDate)) {
                return Carbon::create((int) ($project->tahun ?? $date->year), (int) $date->format('n'), 1)->format('Y-m');
            }
        }

        $payment = $project->payments
            ->first(fn ($payment) => $payment->payment_date && $payment->payment_date->betweenIncluded($startDate, $endDate));

        if ($payment?->payment_date) {
            return Carbon::create((int) ($project->tahun ?? $payment->payment_date->year), (int) $payment->payment_date->format('n'), 1)->format('Y-m');
        }

        return $startDate->format('Y-m');
    }

    private function monthNumberFromName(string $value): ?int
    {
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
