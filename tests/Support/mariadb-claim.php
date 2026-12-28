<?php

use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Support\AcknowledgedMailFake;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || DB::getDriverName() !== 'mariadb'
    || DB::getDatabaseName() !== 'sitepulse_test'
    || ! str_starts_with(DB::scalar('select current_user()'), 'sitepulse_ci@')
    || ! str_contains(DB::scalar('select version()'), 'MariaDB')) {
    exit(2);
}

// Process-local cache locks intentionally leave contention to the database.
config([
    'sitepulse.alerts_enabled' => true,
    'sitepulse.lock_store' => 'array',
    'mail.default' => 'smtp',
    'mail.mailers.smtp.url' => null,
    'mail.mailers.smtp.scheme' => 'smtps',
    'mail.mailers.smtp.host' => 'smtp.example.test',
]);
AcknowledgedMailFake::install();
$connection = DB::scalar('select connection_id()');
DB::listen(function (QueryExecuted $query) use ($connection): void {
    if (str_starts_with($query->sql, 'select `id` from `incident_notifications` ')) {
        echo "ready:{$connection}\n";
        fflush(STDOUT);
        stream_set_timeout(STDIN, 20);
        if (fgets(STDIN) !== "claim\n") {
            exit(3);
        }
    }
});
$result = app(NotificationDispatcher::class)->dispatchPending(1, 50);
if (! $result['lockAcquired'] || ! $result['smtpConfigured'] || $result['failed'] !== 0) {
    exit(4);
}
echo "{$result['claimed']}:{$result['sent']}\n";
