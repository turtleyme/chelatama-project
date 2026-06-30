<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectManager;
use App\Models\ProjectMonthlyCapital;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProjectCapitalController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'project_manager_id' => 'nullable|exists:project_managers,id',
            'bulan' => 'nullable|in:Januari,Februari,Maret,April,Mei,Juni,Juli,Agustus,September,Oktober,November,Desember',
            'tahun' => 'nullable|integer|min:2025|max:2100',
            'sort' => 'nullable|in:period_desc,period_asc,pm,amount_high,amount_low,updated',
        ]);

        $filters = [
            'project_manager_id' => $filters['project_manager_id'] ?? null,
            'bulan' => $this->normalizeMonth($filters['bulan'] ?? null),
            'tahun' => $filters['tahun'] ?? null,
            'sort' => $filters['sort'] ?? 'period_desc',
        ];

        $capitalsQuery = ProjectMonthlyCapital::with('projectManager')
            ->when($filters['project_manager_id'], fn ($query, $managerId) => $query->where('project_manager_id', $managerId))
            ->when($filters['bulan'], fn ($query, $bulan) => $query->where('bulan', $bulan))
            ->when($filters['tahun'], fn ($query, $tahun) => $query->where('tahun', $tahun));

        match ($filters['sort']) {
            'period_asc' => $this->orderByPeriod($capitalsQuery),
            'pm' => $capitalsQuery->join('project_managers', 'project_monthly_capitals.project_manager_id', '=', 'project_managers.id')
                ->select('project_monthly_capitals.*')
                ->orderBy('project_managers.name')
                ->orderByDesc('tahun'),
            'amount_high' => $capitalsQuery->orderByDesc('amount'),
            'amount_low' => $capitalsQuery->orderBy('amount'),
            'updated' => $capitalsQuery->latest('updated_at'),
            default => $this->orderByPeriod($capitalsQuery, 'desc'),
        };

        $capitals = $capitalsQuery
            ->paginate(12)
            ->withQueryString();

        $summaryQuery = ProjectMonthlyCapital::query()
            ->when($filters['project_manager_id'], fn ($query, $managerId) => $query->where('project_manager_id', $managerId))
            ->when($filters['bulan'], fn ($query, $bulan) => $query->where('bulan', $bulan))
            ->when($filters['tahun'], fn ($query, $tahun) => $query->where('tahun', $tahun));

        return view('project_capitals.index', [
            'capitals' => $capitals,
            'filters' => $filters,
            'months' => $this->months(),
            'yearOptions' => $this->yearOptions(),
            'projectManagers' => ProjectManager::uniqueByNormalizedName(),
            'totalCapital' => (float) $summaryQuery->sum('amount'),
            'capitalCount' => (clone $summaryQuery)->count(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateCapital($request);
        $data['bulan'] = $this->normalizeMonth($data['bulan']);

        ProjectMonthlyCapital::updateOrCreate(
            [
                'project_manager_id' => $data['project_manager_id'],
                'bulan' => $data['bulan'],
                'tahun' => $data['tahun'],
            ],
            [
                'amount' => $data['amount'],
                'note' => $data['note'] ?? null,
            ]
        );

        return back()->with('success', 'Modal bulanan berhasil disimpan');
    }

    public function update(Request $request, ProjectMonthlyCapital $projectCapital)
    {
        $data = $this->validateCapital($request);
        $data['bulan'] = $this->normalizeMonth($data['bulan']);

        $duplicate = ProjectMonthlyCapital::where('project_manager_id', $data['project_manager_id'])
            ->where('bulan', $data['bulan'])
            ->where('tahun', $data['tahun'])
            ->whereKeyNot($projectCapital->id)
            ->exists();

        if ($duplicate) {
            return back()->with('error', 'Modal untuk PM, bulan, dan tahun tersebut sudah ada.');
        }

        $projectCapital->update($data);

        return back()->with('success', 'Modal bulanan berhasil diperbarui');
    }

    public function destroy(ProjectMonthlyCapital $projectCapital)
    {
        $projectCapital->delete();

        return back()->with('success', 'Modal bulanan berhasil dihapus');
    }

    private function validateCapital(Request $request): array
    {
        return $request->validate([
            'project_manager_id' => 'required|exists:project_managers,id',
            'bulan' => 'required|in:Januari,Februari,Maret,April,Mei,Juni,Juli,Agustus,September,Oktober,November,Desember',
            'tahun' => 'required|integer|min:2025|max:2100',
            'amount' => 'required|numeric|min:0',
            'note' => 'nullable|string|max:1000',
        ]);
    }

    private function orderByPeriod($query, string $direction = 'asc')
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';
        $caseSql = 'CASE LOWER(bulan) ';

        foreach ($this->months() as $index => $month) {
            $caseSql .= "WHEN '".Str::lower($month)."' THEN ".($index + 1).' ';
        }

        $caseSql .= 'ELSE 99 END';

        return $query
            ->orderBy('tahun', $direction)
            ->orderByRaw("{$caseSql} {$direction}");
    }

    private function normalizeMonth(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $month = Str::lower(trim($value));

        return collect($this->months())
            ->first(fn ($label) => Str::lower($label) === $month) ?? trim($value);
    }

    private function months(): array
    {
        return ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    }

    private function yearOptions(): array
    {
        $years = ProjectMonthlyCapital::query()
            ->pluck('tahun')
            ->merge(Project::query()->whereNotNull('tahun')->pluck('tahun'))
            ->push((int) now()->year)
            ->push((int) now()->addYear()->year)
            ->filter(fn ($year) => (int) $year >= 2025)
            ->map(fn ($year) => (int) $year)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return empty($years) ? range(2025, (int) now()->addYear()->year) : $years;
    }
}
