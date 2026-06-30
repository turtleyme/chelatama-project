<?php

namespace App\Http\Controllers;

use App\Models\WorkType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkTypeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'sort' => 'nullable|in:name,unit,note,projects_high,projects_low,newest,oldest',
        ]);

        $search = $filters['search'] ?? null;
        $sort = $filters['sort'] ?? 'name';

        $workTypes = WorkType::withCount('projects')
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('unit', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
            });

        match ($sort) {
            'name' => $workTypes->orderBy('name')->orderBy('category'),
            'unit' => $workTypes->orderByRaw("CASE WHEN unit IS NULL OR unit = '' THEN 1 ELSE 0 END")->orderBy('unit')->orderBy('name'),
            'note' => $workTypes->orderByRaw("CASE WHEN note IS NULL OR note = '' THEN 1 ELSE 0 END")->orderBy('note')->orderBy('name'),
            'projects_high' => $workTypes->orderByDesc('projects_count')->orderBy('name'),
            'projects_low' => $workTypes->orderBy('projects_count')->orderBy('name'),
            'newest' => $workTypes->latest(),
            'oldest' => $workTypes->oldest(),
            default => $workTypes->orderBy('name')->orderBy('category'),
        };

        $workTypes = $workTypes->get();
        $groupedWorkTypes = $workTypes->groupBy(fn ($workType) => $workType->category ?: 'Umum')
            ->sortKeys();
        $categories = WorkType::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('work_types.index', compact('workTypes', 'groupedWorkTypes', 'categories', 'search', 'sort'));
    }

    public function store(Request $request)
    {
        WorkType::create($this->validatedData($request));

        return back()->with('success', 'Jenis pekerjaan berhasil ditambahkan');
    }

    public function update(Request $request, WorkType $workType)
    {
        $workType->update($this->validatedData($request, $workType));

        return back()->with('success', 'Jenis pekerjaan berhasil diperbarui');
    }

    public function destroy(WorkType $workType)
    {
        $workType->delete();

        return back()->with('success', 'Jenis pekerjaan berhasil dihapus');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'work_type_ids' => 'required|array|min:1',
            'work_type_ids.*' => 'integer|exists:work_types,id',
        ]);

        WorkType::whereIn('id', $data['work_type_ids'])->delete();

        return back()->with('success', count($data['work_type_ids']) . ' jenis pekerjaan berhasil dihapus');
    }

    public function bulkUpdateCategory(Request $request)
    {
        $data = $request->validate([
            'work_type_ids' => 'required|array|min:1',
            'work_type_ids.*' => 'integer|exists:work_types,id',
            'category' => 'nullable|string|max:255',
        ]);

        $category = trim((string) ($data['category'] ?? ''));
        WorkType::whereIn('id', $data['work_type_ids'])->update([
            'category' => $category !== '' ? $category : null,
        ]);

        return back()->with('success', count($data['work_type_ids']) . ' jenis pekerjaan berhasil dipindahkan kategori');
    }

    private function validatedData(Request $request, ?WorkType $workType = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('work_types', 'name')->ignore($workType),
            ],
            'category' => 'nullable|string|max:255',
            'unit' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:1000',
        ]);
    }
}
