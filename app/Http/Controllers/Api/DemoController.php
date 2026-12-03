<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DemoModeService;
use App\Support\ActiveCompany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DemoController extends Controller
{
    public function __construct(
        private readonly DemoModeService $demoService
    ) {}

    public function reset(Request $request): JsonResponse
    {
        if (! ActiveCompany::isDemoUser($request)) {
            return response()->json([
                'message' => 'Esta acción solo está disponible en Modo Demo.',
            ], 403);
        }

        $summary = $this->demoService->resetDemoData($request->user());

        activity('system')
            ->causedBy($request->user())
            ->event('demo_reset')
            ->withProperties($summary)
            ->log('Se restablecieron los datos temporales del Modo Demo');

        return response()->json([
            'message' => "Entorno Demo restablecido: {$summary['employees_count']} empleados en {$summary['departments_count']} departamentos listos para nuevas pruebas.",
            'summary' => $summary,
        ]);
    }
}
