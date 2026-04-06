<?php

declare(strict_types=1);

namespace Quill\Eloquent\Middleware;

use Quill\Eloquent\CapsuleManager;
use Quill\Http\Request;

/**
 * Middleware to guarantee a healthy database connection before dispatching requests.
 * Ideal for high-performance long-running workers.
 */
class EnsureDatabaseConnection
{
    public function __construct(private CapsuleManager $db) {}

    /**
     * Ensure the health of the connection before any following logic.
     *
     * @param Request $request
     * @param callable $next
     * @return mixed
     */
    public function handle(Request $request, callable $next): mixed
    {
        // Perform a ping check and reconnect if needed
        $this->db->ensureConnected();

        return $next($request);
    }
}
