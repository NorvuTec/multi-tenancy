<?php

declare(strict_types=1);

namespace Norvutec\MultiTenancyBundle\Console;

use Symfony\Bundle\FrameworkBundle\Console\Application as BaseApplication;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Registers --tenant on the application definition at construction time.
 *
 * Symfony 8.2's Application::resolveCommandTree() binds argv against the
 * application definition before ConsoleEvents::COMMAND. Adding the option in a
 * COMMAND listener is therefore too late for commands that have tree descendants
 * (e.g. doctrine:migrations:migrate with migrate:customer / migrate:system).
 *
 * Point bin/console at this class (or use {@see RegistersTenantConsoleOptionTrait}
 * in your own Application subclass).
 */
class Application extends BaseApplication
{
    use RegistersTenantConsoleOptionTrait;

    public function __construct(KernelInterface $kernel)
    {
        parent::__construct($kernel);

        $this->registerTenantConsoleOption();
    }
}
