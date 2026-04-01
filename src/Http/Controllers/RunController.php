<?php

namespace Melassy\LaravelMaintenanceTasks\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RunController extends Controller
{
    public function store(Request $request, string $taskName)
    {
        // Implemented in Phase 9 (US3)
        abort(501, 'Not yet implemented');
    }

    public function pause(Request $request, string $taskName, int $id)
    {
        // Implemented in Phase 9 (US3)
        abort(501, 'Not yet implemented');
    }

    public function cancel(Request $request, string $taskName, int $id)
    {
        // Implemented in Phase 9 (US3)
        abort(501, 'Not yet implemented');
    }

    public function resume(Request $request, string $taskName, int $id)
    {
        // Implemented in Phase 9 (US3)
        abort(501, 'Not yet implemented');
    }
}
