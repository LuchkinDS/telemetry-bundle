# Telemetry Bundle

Symfony integration bundle for [`luchkinds/telemetry-core`](https://github.com). Automatically wires device JSON profiles, metric filters, and the telemetry processing `Engine` into the Symfony DI container with native PSR-14 event dispatching.

## Installation

```bash
composer require luchkinds/telemetry-bundle
```

If you are not using Symfony Flex, register the bundle manually in `config/bundles.php`:

```php
return [
    // ...
    TelemetryBundle\TelemetryBundle::class => ['all' => true],
];
```

## Configuration

Create `config/packages/telemetry.yaml` (optional — works out of the box with default settings):

```yaml
telemetry:
    # Load built-in device profiles from telemetry-core (default: true)
    load_built_in_profiles: true

    # Additional directories with your custom JSON device profiles
    profile_paths:
        - '%kernel.project_dir%/config/telemetry/profiles'
```

## Usage

### 1. Inject `Engine` into your service or worker

```php
use TelemetryCore\Engine;
use TelemetryCore\Model\RawPayload;

final readonly class MqttMessageHandler
{
    public function __construct(
        private Engine \$engine,
    ) {}

    public function handle(string topic, string payload): void
    {
        \$this->engine->process(new RawPayload(topic, payload));
    }
}
```

### 2. Listen to processed telemetry events

```php
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use TelemetryCore\Event\TelemetryProcessedEvent;

#[AsEventListener]
final class SaveTelemetryListener
{
    public function __invoke(TelemetryProcessedEvent \$event): void
    {
        packet = event->packet;
        // Save \$packet->metrics to ClickHouse, MySQL, etc.
    }
}
```

### 3. Add custom filters or decoders

Any service implementing `MetricProcessorInterface`, `PayloadDecoderInterface`, or `ProfileLoaderInterface` is automatically registered and tagged by the bundle:

```php
use TelemetryCore\Contract\MetricProcessorInterface;
use TelemetryCore\Model\Metric;

final readonly class TemperatureRangeFilter implements MetricProcessorInterface
{
    public function process(Metric \$metric): ?Metric
    {
        if (\$metric->name === 'temperature' && (\(metric->value < -40 \vert{}\vert{}\)metric->value > 85)) {
            return null;
        }

        return \$metric;
    }
}
```

## License

MIT
