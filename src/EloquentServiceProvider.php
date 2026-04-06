<?php

declare(strict_types=1);

namespace Quill\Eloquent;

use Illuminate\Container\Container as IlluminateContainer;
use Illuminate\Events\Dispatcher;
use Quill\App;

/**
 * Service Provider to integrate Eloquent into the Quill framework.
 * High-performance, zero-config database orchestration.
 */
class EloquentServiceProvider
{
    /**
     * Boot Eloquent with the provided configuration and register it.
     *
     * @param App $app
     * @param array<string, mixed> $config Database configuration.
     * @param string $connectionName
     */
    public static function register(App $app, array $config, string $connectionName = 'default'): void
    {
        $capsule = new CapsuleManager();

        // 1. Add connection
        $capsule->addConnection($config, $connectionName);

        // 2. Set event dispatcher for model events (e.g., observer, boot)
        $capsule->setEventDispatcher(new Dispatcher(new IlluminateContainer()));

        // 3. Make global (Eloquent Model static resolution)
        $capsule->setAsGlobal();

        // 4. Boot ORM
        $capsule->bootEloquent();

        // 5. Register in Quill container
        $app->singleton(CapsuleManager::class, $capsule);
        $app->singleton('db', function () use ($capsule) {
            return $capsule->getDatabaseManager();
        });
    }
}
