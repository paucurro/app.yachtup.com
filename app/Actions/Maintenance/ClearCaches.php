<?php

namespace App\Actions\Maintenance;

use Illuminate\Support\Facades\Artisan;

/**
 * The same Artisan commands as cart.bat, for servers without a console.
 */
class ClearCaches
{
    /**
     * @var list<string>
     */
    public const COMMANDS = [
        'cache:clear',
        'config:clear',
        'optimize:clear',
        'route:clear',
        'view:clear',
        'clear-compiled',
    ];

    /**
     * Run every command, even if one fails.
     *
     * @return array<string, string> "ok" or the exit code of each command
     */
    public function handle(): array
    {
        $results = [];

        foreach (self::COMMANDS as $command) {
            $exitCode = Artisan::call($command);
            $results[$command] = $exitCode === 0 ? 'ok' : "error ({$exitCode})";
        }

        return $results;
    }
}
