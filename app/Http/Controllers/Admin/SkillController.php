<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SkillController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(): View
    {
        $skills = Skill::query()
            ->withCount('artisans')
            ->orderBy('name')
            ->get();

        return view('admin.skills.index', compact('skills'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:skills,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $skill = Skill::query()->create([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        $this->auditService->record('skill.created', $skill, after: ['name' => $skill->name]);

        return redirect()
            ->route('admin.skills.index')
            ->with('status', "Skill {$skill->name} created.");
    }

    public function update(Request $request, Skill $skill): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('skills', 'name')->ignore($skill->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $skill->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditService->record('skill.updated', $skill, after: ['name' => $skill->name, 'is_active' => $skill->is_active]);

        return redirect()
            ->route('admin.skills.index')
            ->with('status', "Skill {$skill->name} updated.");
    }
}
