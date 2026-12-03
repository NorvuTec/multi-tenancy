# Multi-Tenancy Bundle

The Multi-Tenancy Bundle will manage the multi-tenancy for your Symfony application.  
It will allow you to have multiple tenants in your application and manage them easily.  

The tenancy currently supports the following features:
- Database Configuration per Tenant

## Compatibility

- Symfony components: `^8.0`
- Doctrine stack: aligned to Symfony 8 compatible major versions
- Goal: clean Symfony 8 baseline without strict minor pins

## Installation

```bash
composer require norvutec/multi-tenancy
```

### Doctrine Configuration

```yaml
doctrine:
    dbal:
        default_connection: default
        connections:
          default:
              url: '%env(resolve:DATABASE_URL)%'
              driver: 'pdo_mysql'
              charset: utf8mb4
              server_version: '10.6.16-MariaDB'
              profiling_collect_backtrace: '%kernel.debug%'
              use_savepoints: true
          tenant:
            url: '%env(resolve:DATABASE_URL)%'
            driver: 'pdo_mysql'
            charset: utf8mb4
            server_version: '10.6.16-MariaDB'
            profiling_collect_backtrace: '%kernel.debug%'
            use_savepoints: true
            wrapper_class: Norvutec\MultiTenancyBundle\Doctrine\DBAL\TenantConnection

    orm:
        default_entity_manager: default
        entity_managers:
            default:
                connection: default
                mappings:
                  System:
                      is_bundle: false
                      type: attribute
                      dir: '%kernel.project_dir%/src/Entity/System'
                      prefix: 'App\Entity\System'
                      alias: System
            tenant:
                connection: tenant
                mappings:
                  Tenant:
                    is_bundle: false
                    type: attribute
                    dir: '%kernel.project_dir%/src/Entity/Tenant'
                    prefix: 'App\Entity\Tenant'
                    alias: Tenant
```

### Multi-Tenancy Configuration
Create File config/packages/multi_tenancy.yaml
```yaml
multi_tenancy:
  tenant_class: App\Entity\System\Tenant ## Class Implementing Tenant Interface
  tenant_select_route: app_test2 ## Route for Tenant Selection redirection
  tenant_migration_config: 'config/migrations/tenant.yaml' ## Migration Configuration for Tenant
```

### Console: `--tenant` Option

Since Symfony Console 8.2, `Application::resolveCommandTree()` binds argv against the
application definition **before** `ConsoleEvents::COMMAND`. The global `--tenant` option
must therefore be registered at Application construction time — not in an event listener.

Point `bin/console` at the bundle Application:

```php
#!/usr/bin/env php
<?php

use App\Kernel;
use Norvutec\MultiTenancyBundle\Console\Application;
use Symfony\Component\Console\Input\ArgvInput;

// ... bootstrap ...

return function (array $context) {
    $kernel = new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);

    return new Application($kernel);
};
```

If your project already has a custom `Application` subclass, use the trait instead:

```php
use Norvutec\MultiTenancyBundle\Console\RegistersTenantConsoleOptionTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application as BaseApplication;

class Application extends BaseApplication
{
    use RegistersTenantConsoleOptionTrait;

    public function __construct(KernelInterface $kernel)
    {
        parent::__construct($kernel);
        $this->registerTenantConsoleOption();
    }
}
```

