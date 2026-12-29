<?php

namespace App\Jobs;

use App\Http\Controllers\ApplicationController;
use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AnalyzeCvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $applicationId;

    public int $timeout = 300;

    public int $tries = 1;

    public function __construct(int $applicationId)
    {
        $this->applicationId = $applicationId;
    }

    public function handle(): void
    {
        $application = Application::find($this->applicationId);

        if ($application == null) {
            return;
        }

        $controller = new ApplicationController();
        $controller->processSingleApplication($application);
    }
}
