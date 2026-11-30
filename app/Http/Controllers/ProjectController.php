<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $selectedProgram = (string) $request->query('program', 'semua');
        if ($selectedProgram !== 'semua' && ! array_key_exists($selectedProgram, Project::PROGRAM_TYPES)) {
            $selectedProgram = 'semua';
        }

        $selectedYear = (string) $request->query('year', 'semua');
        $search = trim((string) $request->query('q', ''));

        $availableYears = Project::published()
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->toArray();

        $projects = Project::published()
            ->with(['contributors' => function ($q) {
                $q->orderBy('sort_order');
            }])
            ->filterByProgramType($selectedProgram)
            ->filterByYear($selectedYear)
            ->search($search)
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('projects.index', [
            'projects' => $projects,
            'availableYears' => $availableYears,
            'programTypes' => Project::PROGRAM_TYPES,
            'selectedProgram' => $selectedProgram,
            'selectedYear' => $selectedYear,
            'search' => $search,
        ]);
    }

    public function show(string $slug): View
    {
        $project = Project::published()
            ->with(['contributors', 'techStackItems'])
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedProjects = Project::published()
            ->where('id', '!=', $project->id)
            ->orderByDesc('year')
            ->take(2)
            ->get();

        return view('projects.show', compact('project', 'relatedProjects'));
    }
}
