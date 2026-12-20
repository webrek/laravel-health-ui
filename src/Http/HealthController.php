<?php

namespace Webrek\HealthUi\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Webrek\HealthUi\HealthChecker;
use Webrek\HealthUi\HealthReport;

class HealthController
{
    public function __invoke(Request $request, HealthChecker $checker): JsonResponse|Response
    {
        $showDetails = $request->boolean('details');
        if ($showDetails) {
            Gate::authorize((string) config('health-ui.details_gate', 'viewHealthDetails'), $request);
        }

        $report = $checker->run();
        $code = $report->isHealthy() ? 200 : 503;

        if ($request->wantsJson() || $request->boolean('json')) {
            return response()->json($showDetails ? $report->toArray() : $report->toPublicArray(), $code);
        }

        // Published/custom views may not yet honor showDetails. Public views
        // must never receive the diagnostic rows in the first place.
        $viewReport = $showDetails ? $report : new HealthReport([], $report->status);

        return response()->view('health-ui::status', ['report' => $viewReport, 'showDetails' => $showDetails], $code);
    }
}
