<?php

declare(strict_types=1);

namespace Quill\Eloquent\Tests;

use PHPUnit\Framework\TestCase;
use Quill\App;
use Quill\Eloquent\EloquentServiceProvider;
use Quill\Eloquent\CapsuleManager;
use Illuminate\Database\Eloquent\Model;
use Quill\Eloquent\Middleware\EnsureDatabaseConnection;
use Quill\Http\Request;
use Quill\Container\Container;

class EloquentTest extends TestCase
{
    protected App $app;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app = new App(['env' => 'test']);
        $this->app->setContainer(new Container());
        
        // SQLite in-memory for testing
        EloquentServiceProvider::register($this->app, [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
    }

    public function testCapsuleIsRegisteredInContainer(): void
    {
        $this->assertTrue($this->app->has(CapsuleManager::class));
    }

    public function testModelsCanBeUsed(): void
    {
        // Simple schema setup
        $capsule = $this->app->getRouter()->getContainer()->get(CapsuleManager::class);
        $capsule->getConnection()->getSchemaBuilder()->create('users', function ($table) {
            $table->increments('id');
            $table->string('name');
            $table->timestamps();
        });

        // Use model
        $user = new class extends Model {
            protected $table = 'users';
            protected $fillable = ['name'];
        };
        
        $user->create(['name' => 'Ahmed']);
        
        $this->assertEquals(1, $user->count());
        $this->assertEquals('Ahmed', $user->first()->name);
    }

    public function testEnsureConnectionMiddleware(): void
    {
        $capsule = $this->app->getRouter()->getContainer()->get(CapsuleManager::class);
        $middleware = new EnsureDatabaseConnection($capsule);
        
        $request = new Request();
        $called = false;
        
        $next = function () use (&$called) {
            $called = true;
            return 'ok';
        };

        $result = $middleware->handle($request, $next);
        
        $this->assertTrue($called);
        $this->assertEquals('ok', $result);
    }
}
