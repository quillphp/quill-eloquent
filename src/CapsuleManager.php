<?php

declare(strict_types=1);

namespace Quill\Eloquent;

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use Throwable;

/**
 * Worker-safe Capsule Manager for Quill.
 * High-performance database management for long-running processes.
 */
class CapsuleManager extends Capsule
{
    /**
     * Ensure the database connection is healthy.
     * Performs a 'ping' and re-establishes connection if stale.
     * Useful for CLI workers to prevent 'MySQL has gone away' or 'Lost connection' errors.
     */
    public function ensureConnected(?string $name = null): void
    {
        try {
            $connection = $this->getConnection($name);
            
            // Perform a minimal health check query
            $connection->getDoctrineConnection()->executeQuery('SELECT 1');
        } catch (Throwable) {
            // Re-establish connection if the query fails (connection dropped)
            $this->reconnect($name);
        }
    }

    /**
     * Terminate and re-establish a dropped connection.
     */
    public function reconnect(?string $name = null): void
    {
        $name = $name ?: 'default';
        
        // Purge existing connection in the manager
        $this->getDatabaseManager()->purge($name);
        
        // Re-requesting the connection will trigger a fresh PDO instantiation
        $this->getConnection($name);
    }
}
