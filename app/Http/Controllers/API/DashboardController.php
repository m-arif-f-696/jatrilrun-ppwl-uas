<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminRequest;
use App\Http\Resources\Dashboard\RegistrationStatisticResource;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    //
    protected DashboardService $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function getAdminStats(AdminRequest $request)
    {
        // Implementasi logika untuk mendapatkan statistik admin
        // Misalnya, menghitung jumlah pengguna, jumlah event, dll.
        $statistics = $this->dashboardService->getAdminStatistics($request->user()->id);

        return (new RegistrationStatisticResource($statistics))->response()->setStatusCode(200);
    }

    public function getSuperAdminStats(AdminRequest $request)
    {
        // Implementasi logika untuk mendapatkan statistik admin
        // Misalnya, menghitung jumlah pengguna, jumlah event, dll.
        $statistics = $this->dashboardService->getSuperAdminStatistics();

        return (new RegistrationStatisticResource($statistics))->response()->setStatusCode(200);
    }

    public function getRunnerStats(AdminRequest $request)
    {
        // Implementasi logika untuk mendapatkan statistik admin
        // Misalnya, menghitung jumlah pengguna, jumlah event, dll.
        $statistics = $this->dashboardService->getRunnerStatistics($request->user()->id);

        return (new RegistrationStatisticResource($statistics))->response()->setStatusCode(200);
    }
}
