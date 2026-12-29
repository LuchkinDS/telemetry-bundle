<?php

declare(strict_types=1);

namespace TelemetryBundle\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TelemetryBundle\TelemetryBundle;
use TelemetryCore\Decoder\DecoderFactory;
use TelemetryCore\Engine;
use TelemetryCore\Model\RawPayload;
use TelemetryCore\Profile\JsonFileProfileLoader;

#[CoversClass(TelemetryBundle::class)]
final class TelemetryBundleTest extends TestCase
{
    public function testBundleRegistersBuiltInProfileLoaderAndLoadsProfiles(): void
    {
        $kernel = new TestKernel();
        $kernel->boot();

        $container = $kernel->getContainer();

        self::assertTrue($container->has('telemetry_core.loader.built_in'));

        /** @var JsonFileProfileLoader $loader */
        $loader = $container->get('telemetry_core.loader.built_in');
        $decoders = (new DecoderFactory())->createFromLoader($loader);

        // Проверяем, что бандл через симлинк нашёл profiles/zigbee2mqtt.json в ядре
        self::assertCount(1, $decoders);
        self::assertSame('zigbee2mqtt', $decoders[0]->getProfileId());

        $kernel->shutdown();
    }

    public function testTagsBuiltInAndCustomProfileLoaders(): void
    {
        $kernel = new TestKernel([
            'profile_paths' => ['/custom/dir1', '/custom/dir2'],
        ]);
        $kernel->boot();

        self::assertSame([
            'telemetry_core.loader.built_in',
            'telemetry_core.loader.custom_0',
            'telemetry_core.loader.custom_1',
        ], $kernel->taggedProfileLoaders);

        $kernel->shutdown();
    }

    public function testEngineServiceProcessesTelemetryOutOfTheBox(): void
    {
        $kernel = new TestKernel();
        $kernel->boot();

        /** @var Engine $engine */
        $engine = $kernel->getContainer()->get(Engine::class);

        $result = $engine->process(new RawPayload(
            source: 'zigbee2mqtt/living_room_sensor',
            payload: '{"temperature": 22.8, "humidity": 45}'
        ));

        self::assertNotNull($result->packet);
        self::assertSame('living_room_sensor', $result->packet->deviceId);
        self::assertSame(22.8, $result->packet->metrics['temperature']->value);

        $kernel->shutdown();
    }
}
