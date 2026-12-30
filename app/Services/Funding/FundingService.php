<?php

namespace App\Services\Funding;

use App\Enums\FundingApplicationStatus;
use App\Models\FundedProject;
use App\Models\FundingApplication;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class FundingService
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    /**
     * Convert an approved funding application into a FundedProject once only (FUND-02).
     */
    public function convertToProject(
        FundingApplication $application,
        string $projectCode,
        float|string $approvedAmount,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $conditions = null
    ): FundedProject {
        $code = strtoupper(trim($projectCode));
        $amount = round((float) $approvedAmount, 2);

        if ($amount <= 0) {
            throw new FundingException('Approved project amount must be greater than zero.');
        }

        return DB::transaction(function () use ($application, $code, $amount, $startDate, $endDate, $conditions): FundedProject {
            /** @var FundingApplication $locked */
            $locked = FundingApplication::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== FundingApplicationStatus::Approved) {
                throw new FundingException('Only approved funding applications can be converted into a funded project.');
            }

            if (FundedProject::query()->where('application_id', $locked->id)->exists()) {
                throw new FundingException('This funding application has already been converted into a funded project.');
            }

            $project = FundedProject::query()->create([
                'application_id' => $locked->id,
                'project_code' => $code,
                'title' => $locked->title,
                'approved_amount' => $amount,
                'currency' => $locked->currency,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'conditions' => $conditions,
                'status' => 'active',
            ]);

            $this->auditService->record('funding.project_converted', $project, after: [
                'application_id' => $locked->id,
                'project_code' => $project->project_code,
                'approved_amount' => $amount,
                'currency' => $project->currency,
            ]);

            return $project;
        });
    }
}
