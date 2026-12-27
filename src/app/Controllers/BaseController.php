<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }

    /**
     * Safe multi-tab redirect back that NEVER leaks across isolated portals
     * (/super-admin, /business, /meu-pet) even when all 3 are open in parallel tabs.
     * Unlike CI4's redirect()->back(), which relies on session `_ci_previous_url`
     * shared across tabs, this strictly validates the current tab's HTTP Referer
     * against the expected portal prefix and falls back to $fallback.
     */
    protected function portalBack(string $portalPrefix, string $fallback): \CodeIgniter\HTTP\RedirectResponse
    {
        $referer = trim((string) $this->request->getHeaderLine('Referer'));
        if ($referer !== '') {
            $refParts = parse_url($referer);
            $baseParts = parse_url(base_url());
            $refPath = (string) ($refParts['path'] ?? '');
            $refQuery = isset($refParts['query']) && $refParts['query'] !== '' ? '?' . $refParts['query'] : '';
            $sameHost = !isset($refParts['host'])
                || (isset($baseParts['host']) && strtolower((string) $refParts['host']) === strtolower((string) $baseParts['host']));

            if ($sameHost && str_starts_with($refPath, $portalPrefix)) {
                return redirect()->to($refPath . $refQuery);
            }
        }

        return redirect()->to($fallback);
    }
}
