<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Maintenance\ClearCaches;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\App;

/**
 * /cart: clears the caches like cart.bat and shows the versions, for the admin only.
 */
class ClearCachesController extends Controller
{
    public function __invoke(ClearCaches $clearCaches): JsonResponse
    {
        return response()->json([
            'php' => PHP_VERSION,
            'laravel' => App::version(),
            'environment' => App::environment(),
            'commands' => $clearCaches->handle(),
            'at' => now()->toDateTimeString(),
        ], options: JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
