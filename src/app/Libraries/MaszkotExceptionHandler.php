<?php

namespace App\Libraries;

use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Exceptions as ExceptionsConfig;
use Throwable;

/**
 * Custom Global Exception Handler for Maszkot (composition over final CI4 ExceptionHandler):
 * - Captures all HTTP >= 500 / critical unhandled exceptions.
 * - Immediately emails Super Admin via SystemAlertService (with 5-min deduplication & direct SMTP fallback if DB is down).
 * - Renders a clean, branded Maszkot error page with Incident ID (hiding stack traces in production).
 */
class MaszkotExceptionHandler implements ExceptionHandlerInterface
{
    private ExceptionHandler $defaultHandler;

    public function __construct(ExceptionsConfig $config)
    {
        $this->defaultHandler = new ExceptionHandler($config);
    }

    public function handle(
        Throwable $exception,
        RequestInterface $request,
        ResponseInterface $response,
        int $statusCode,
        int $exitCode
    ): void {
        $isCritical = ($statusCode >= 500 || $statusCode < 400);
        $incidentId = 'MZ-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        if ($isCritical) {
            SystemAlertService::notifyCriticalError($exception, $statusCode >= 400 ? $statusCode : 500, $incidentId);
        }

        // Keep CLI output standard for Spark commands
        if (is_cli()) {
            $this->defaultHandler->handle($exception, $request, $response, $statusCode, $exitCode);
            return;
        }

        // JSON response for API / AJAX requests
        $path = method_exists($request, 'getUri') ? (string) $request->getUri()->getPath() : (string) ($_SERVER['REQUEST_URI'] ?? '');
        $accept = $request->getHeaderLine('Accept');
        if (str_starts_with(ltrim($path, '/'), 'api/') || str_contains($accept, 'application/json')) {
            $httpCode = ($statusCode >= 400 && $statusCode < 600) ? $statusCode : 500;
            $payload = [
                'error'       => $httpCode === 404 ? 'Recurso não encontrado.' : 'Erro interno inesperado no servidor.',
                'incident_id' => $incidentId,
            ];
            if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                $payload['debug_message'] = $exception->getMessage();
                $payload['debug_file'] = $exception->getFile() . ':' . $exception->getLine();
            }
            $response->setStatusCode($httpCode)->setJSON($payload)->send();
            if (ENVIRONMENT !== 'testing') {
                exit($exitCode);
            }
            return;
        }

        // Branded Maszkot 500 page for all critical HTML errors
        if ($isCritical) {
            $httpCode = ($statusCode >= 500 && $statusCode < 600) ? $statusCode : 500;
            $showDebug = (defined('ENVIRONMENT') && ENVIRONMENT === 'development');
            $errorView = APPPATH . 'Views/errors/html/production.php';

            ob_start();
            $code = $httpCode;
            $title = 'Erro Interno do Servidor';
            $message = $exception->getMessage();
            $file = $exception->getFile();
            $line = $exception->getLine();
            $trace = $exception->getTraceAsString();
            $exceptionClass = get_class($exception);
            include $errorView;
            $html = (string) ob_get_clean();

            $response->setStatusCode($httpCode)
                ->setContentType('text/html', 'UTF-8')
                ->setBody($html)
                ->send();

            if (ENVIRONMENT !== 'testing') {
                exit($exitCode);
            }
            return;
        }

        // Branded Maszkot 404 page
        if ($statusCode === 404) {
            ob_start();
            include APPPATH . 'Views/errors/html/error_404.php';
            $html = (string) ob_get_clean();

            $response->setStatusCode(404)
                ->setContentType('text/html', 'UTF-8')
                ->setBody($html)
                ->send();

            if (ENVIRONMENT !== 'testing') {
                exit($exitCode);
            }
            return;
        }

        // For other 4xx, delegate to CI4 default handler
        $this->defaultHandler->handle($exception, $request, $response, $statusCode, $exitCode);
    }
}
