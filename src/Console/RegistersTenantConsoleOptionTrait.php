<?php

declare(strict_types=1);

namespace Norvutec\MultiTenancyBundle\Console;

use Symfony\Component\Console\Input\InputOption;

/**
 * Registers the global --tenant console option on an Application definition.
 *
 * Use this trait when your application already extends a custom Console Application
 * and cannot switch to {@see Application} directly. Call
 * {@see registerTenantConsoleOption()} from your constructor after parent::__construct().
 *
 * Symfony 8.2's Application::resolveCommandTree() binds argv against the
 * application definition before ConsoleEvents::COMMAND, so the option must exist
 * at construction time.
 */
trait RegistersTenantConsoleOptionTrait
{
    protected function registerTenantConsoleOption(): void
    {
        $definition = $this->getDefinition();
        if (!$definition->hasOption('tenant')) {
            $definition->addOption(
                new InputOption('tenant', null, InputOption::VALUE_OPTIONAL, 'The identifier of the tenant', null)
            );
        }
    }
}
