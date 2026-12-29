<?php

declare(strict_types=1);

namespace TelemetryBundle;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use TelemetryCore\Contract\{MetricProcessorInterface, PayloadDecoderInterface, ProfileLoaderInterface};
use TelemetryCore\Decoder\{DecoderChain, DecoderFactory};
use TelemetryCore\Engine;
use TelemetryCore\Profile\JsonFileProfileLoader;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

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
        // 1. Автотегирование интерфейсов расширения
        $container->registerForAutoconfiguration(ProfileLoaderInterface::class)
            ->addTag('telemetry.profile_loader');

        $container->registerForAutoconfiguration(PayloadDecoderInterface::class)
            ->addTag('telemetry.decoder');

        $container->registerForAutoconfiguration(MetricProcessorInterface::class)
            ->addTag('telemetry.metric_processor');

        $services = $configurator->services()
            ->defaults()
            ->autowire()
            ->autoconfigure();

        $services->set(DecoderFactory::class);

        // 2. Встроенный загрузчик профилей из ядра
        if ($config['load_built_in_profiles']) {
            $builtInProfilesDir = \dirname((new \ReflectionClass(DecoderFactory::class))->getFileName(), 3) . '/profiles';

            $services->set('telemetry_core.loader.built_in', JsonFileProfileLoader::class)
                ->args(['$directory' => $builtInProfilesDir])
                ->tag('telemetry.profile_loader');
        }

        // 3. Пользовательские загрузчики профилей
        foreach ($config['profile_paths'] as $index => $path) {
            $services->set('telemetry_core.loader.custom_' . $index, JsonFileProfileLoader::class)
                ->args(['$directory' => $path])
                ->tag('telemetry.profile_loader');
        }

        // 4. Собираем декодеры из всех загрузчиков с тегом telemetry.profile_loader
        $services->set('telemetry_core.profile_decoders', 'array')
            ->factory([service(DecoderFactory::class), 'createFromLoaders'])
            ->args([tagged_iterator('telemetry.profile_loader')]);

        // 5. Регистрируем DecoderChain и главный Engine по имени класса (FQCN)
        $services->set(DecoderChain::class)
            ->args(['$decoders' => service('telemetry_core.profile_decoders')]);

        $services->set(Engine::class)
            ->args([
                '$decoderChain' => service(DecoderChain::class),
                '$processors' => tagged_iterator('telemetry.metric_processor'),
            ]);
    }
}
