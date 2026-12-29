<?php

declare(strict_types=1);

namespace TelemetryBundle\Tests;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;
use TelemetryBundle\TelemetryBundle;
use TelemetryCore\Engine;

final class TestKernel extends Kernel
{
    /** @var string[] */
    public array $taggedProfileLoaders = [];

    /**
     * @param array<string, mixed> $bundleConfig
     */
    public function __construct(
        private readonly array $bundleConfig = [],
    ) {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        return [
            new TelemetryBundle(),
        ];
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->loadFromExtension('telemetry', $this->bundleConfig);
        });
    }

    protected function build(ContainerBuilder $container): void
    {
        $kernel = $this;

        $container->addCompilerPass(new class ($kernel) implements CompilerPassInterface {
            public function __construct(private readonly TestKernel $kernel) {}

            public function process(ContainerBuilder $container): void
            {
                // Запоминаем все сервисы, получившие тег telemetry.profile_loader
                $this->kernel->taggedProfileLoaders = array_keys(
                    $container->findTaggedServiceIds('telemetry.profile_loader')
                );

                if ($container->hasDefinition('telemetry_core.loader.built_in')) {
                    $container->getDefinition('telemetry_core.loader.built_in')->setPublic(true);
                }

                if ($container->hasDefinition(Engine::class)) {
                    $container->getDefinition(Engine::class)->setPublic(true);
                }
            }
        });
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/telemetry_bundle_test/cache_' . uniqid();
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/telemetry_bundle_test/logs';
    }
}
