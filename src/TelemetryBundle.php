<?php

declare(strict_types=1);

namespace TelemetryBundle;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use TelemetryCore\Contract\ProfileLoaderInterface;
use TelemetryCore\Decoder\DecoderFactory;
use TelemetryCore\Profile\JsonFileProfileLoader;
use function dirname;

final class TelemetryBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
            ->booleanNode('load_built_in_profiles')
            ->defaultTrue()
            ->info('Загружать ли встроенные JSON-профили из пакета telemetry-core')
            ->end()
            ->arrayNode('profile_paths')
            ->scalarPrototype()->end()
            ->defaultValue([])
            ->info('Дополнительные папки с пользовательскими JSON-профилями')
            ->end()
            ->end();
    }

    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        // 1. Любой новый класс в проекте, реализующий ProfileLoaderInterface, получит этот тег сам
        $container->registerForAutoconfiguration(ProfileLoaderInterface::class)
            ->addTag('telemetry.profile_loader');

        $services = $configurator->services()
            ->defaults()
            ->autowire()
            ->autoconfigure();

        $services->set(DecoderFactory::class);

        // 2. Встроенный загрузчик профилей из telemetry-core/profiles
        if ($config['load_built_in_profiles']) {
            $builtInProfilesDir = dirname((new \ReflectionClass(DecoderFactory::class))->getFileName(), 3) . '/profiles';

            $services->set('telemetry_core.loader.built_in', JsonFileProfileLoader::class)
                ->args(['$directory' => $builtInProfilesDir])
                ->tag('telemetry.profile_loader');
        }

        // 3. Пользовательские загрузчики из массива profile_paths
        foreach ($config['profile_paths'] as $index => $path) {
            $services->set('telemetry_core.loader.custom_' . $index, JsonFileProfileLoader::class)
                ->args(['$directory' => $path])
                ->tag('telemetry.profile_loader');
        }
    }
}
