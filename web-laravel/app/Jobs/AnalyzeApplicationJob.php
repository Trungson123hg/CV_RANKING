<?php

namespace App\Jobs;

use App\Models\Application;
use App\Services\ApplicationAnalyzerService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AnalyzeApplicationJob implements ShouldQueue
{
    use Queueable;

    public int $applicationId;
    public int $tries = 3;
    public int $timeout = 300;
    public int $backoff = 10;

    public function __construct(int $applicationId)
    {
        $this->applicationId = $applicationId;
    }

    public function handle(): void
    {
        $application = Application::with('job')->find($this->applicationId);

        if ($application == null) {
            return;
        }

        $service = new ApplicationAnalyzerService();
        $service->analyze($application);
    }
}
