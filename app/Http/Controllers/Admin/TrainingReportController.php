<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArtisanStage;
use App\Enums\ArtisanStatus;
use App\Enums\AssessmentOutcome;
use App\Enums\CompletionStatus;
use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\TrainingAssessment;
use App\Models\TrainingParticipant;
use App\Models\TrainingProgramme;
use Illuminate\View\View;

class TrainingReportController extends Controller
{
    public function index(): View
    {
        $stageBreakdown = [];
        foreach (ArtisanStage::cases() as $stage) {
            $stageBreakdown[$stage->value] = [
                'label' => $stage->label(),
                'count' => Artisan::query()
                    ->where('status', ArtisanStatus::Active->value)
                    ->where('stage', $stage->value)
                    ->count(),
            ];
        }

        $totalRegistrations = TrainingParticipant::query()->count();
        $completedRegistrations = TrainingParticipant::query()
            ->where('completion_status', CompletionStatus::Completed->value)
            ->count();

        $totalAssessments = TrainingAssessment::query()->count();
        $competentAssessments = TrainingAssessment::query()
            ->where('outcome', AssessmentOutcome::Competent->value)
            ->count();

        $programmes = TrainingProgramme::query()
            ->withCount('sessions')
            ->with(['sessions' => fn ($q) => $q->withCount('participants')])
            ->latest('start_date')
            ->get();

        return view('admin.training.report', [
            'stageBreakdown' => $stageBreakdown,
            'totalActiveArtisans' => Artisan::query()->where('status', ArtisanStatus::Active->value)->count(),
            'totalRegistrations' => $totalRegistrations,
            'completedRegistrations' => $completedRegistrations,
            'completionRate' => $totalRegistrations > 0 ? round(($completedRegistrations / $totalRegistrations) * 100, 1) : 0,
            'totalAssessments' => $totalAssessments,
            'competentAssessments' => $competentAssessments,
            'programmes' => $programmes,
        ]);
    }
}
