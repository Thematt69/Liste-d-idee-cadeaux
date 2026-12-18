<?php

require_once __DIR__ . '/../config/index.php';

function app_report_error(Throwable $error, string $code): string
{
    try {
        $directory = app_configuration()->logDirectory();
    } catch (Throwable $configurationError) {
        $directory = null;
    }
    $sink = null;
    try {
        $sink = \App\Observability\SentryEventSink::fromSettings(app_configuration()->sentry());
    } catch (Throwable $reportingError) {
        error_log('Initialisation du reporting distant indisponible.');
    }
    try {
        $id = (new \App\Observability\SafeErrorReporter($directory, dirname(__DIR__, 2), 5242880, $sink))
            ->report($error, $code);
    } catch (Throwable $reportingError) {
        // A reporting failure must never expose the original exception or change a committed operation.
        error_log('Diagnostic applicatif indisponible.');
        return '';
    }
    if (!headers_sent()) {
        header('X-Error-Id: ' . $id);
    }
    return $id;
}

ini_set('display_errors', '0');
set_exception_handler(static function (Throwable $error) {
    app_report_error($error, 'uncaught');
    http_response_code(503);
    exit('Service temporairement indisponible.');
});
