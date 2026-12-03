<?php

declare(strict_types=1);

namespace Norvutec\MultiTenancyBundle\Tests\Unit\Console;

use Doctrine\ORM\EntityManagerInterface;
use Norvutec\MultiTenancyBundle\Console\Application as MultiTenancyConsoleApplication;
use Norvutec\MultiTenancyBundle\Doctrine\DBAL\TenantConnectionInterface;
use Norvutec\MultiTenancyBundle\EventSubscriber\TenantRequestListener;
use Norvutec\MultiTenancyBundle\Service\MultiTenancyService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * Guards --tenant as a global console option after Symfony 8.2 command trees.
 */
final class TenantConsoleOptionTest extends TestCase
{
    public function testBundleConsoleApplicationRegistersTenantOptionEarly(): void
    {
        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getEnvironment')->willReturn('test');

        $application = new MultiTenancyConsoleApplication($kernel);

        self::assertTrue($application->getDefinition()->hasOption('tenant'));
        $option = $application->getDefinition()->getOption('tenant');
        self::assertSame('The identifier of the tenant', $option->getDescription());
        self::assertTrue($option->isValueOptional());
    }

    /**
     * Mirrors Symfony 8.2 Application::resolveCommandTree(): parent commands with
     * descendants bind argv against the application definition before COMMAND fires.
     */
    public function testEarlyTenantOptionIsAcceptedForCommandWithTreeDescendants(): void
    {
        $application = new Application('test');
        $application->setAutoExit(false);
        $application->setCatchExceptions(false);
        $application->getDefinition()->addOption(
            new InputOption('tenant', null, InputOption::VALUE_OPTIONAL, 'The identifier of the tenant', null)
        );

        $parent = new class ('doctrine:migrations:migrate') extends Command {
            public mixed $seenTenant = null;

            protected function configure(): void
            {
                $this->addOption('em', null, InputOption::VALUE_REQUIRED);
                $this->addOption('dry-run', null, InputOption::VALUE_NONE);
            }

            protected function execute(InputInterface $input, OutputInterface $output): int
            {
                $this->seenTenant = $input->getOption('tenant');

                return Command::SUCCESS;
            }
        };
        $child = new class ('doctrine:migrations:migrate:customer') extends Command {
            protected function execute(InputInterface $input, OutputInterface $output): int
            {
                return Command::SUCCESS;
            }
        };

        $application->addCommand($parent);
        $application->addCommand($child);

        $input = new ArgvInput([
            'bin/console',
            'doctrine:migrations:migrate',
            '--em=customer',
            '--tenant=acme',
            '--dry-run',
        ]);
        $input->setInteractive(false);

        $exitCode = $application->run($input, new NullOutput());

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame('acme', $parent->seenTenant);
    }

    public function testListenerLoadsTenantWhenOptionIsPresent(): void
    {
        $tenancy = new RecordingMultiTenancyService(
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(TenantConnectionInterface::class),
            \stdClass::class,
        );

        $listener = new TenantRequestListener(
            $tenancy,
            $this->createStub(RouterInterface::class),
            'app_tenant_select',
        );

        $command = $this->createStub(Command::class);
        $command->method('getName')->willReturn('doctrine:migrations:migrate');

        $definition = new InputDefinition([
            new InputOption('tenant', null, InputOption::VALUE_OPTIONAL),
        ]);
        $input = new ArrayInput(['--tenant' => 'acme'], $definition);

        $listener->onConsoleCommand(new ConsoleCommandEvent($command, $input, new NullOutput()));

        self::assertSame('acme', $tenancy->loadedIdentifier);
    }

    public function testListenerDoesNotLoadTenantWhenOptionIsMissing(): void
    {
        $tenancy = new RecordingMultiTenancyService(
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(TenantConnectionInterface::class),
            \stdClass::class,
        );

        $listener = new TenantRequestListener(
            $tenancy,
            $this->createStub(RouterInterface::class),
            'app_tenant_select',
        );

        $command = $this->createStub(Command::class);
        $command->method('getName')->willReturn('about');

        $input = new ArrayInput([]);

        $listener->onConsoleCommand(new ConsoleCommandEvent($command, $input, new NullOutput()));

        self::assertNull($tenancy->loadedIdentifier);
    }
}

/**
 * Concrete MultiTenancyService double — not a PHPUnit mock of a final class.
 */
final class RecordingMultiTenancyService extends MultiTenancyService
{
    public ?string $loadedIdentifier = null;

    public function loadTenantByIdentifier(string $identifier): void
    {
        $this->loadedIdentifier = $identifier;
    }
}
