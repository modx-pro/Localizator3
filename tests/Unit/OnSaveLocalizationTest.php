<?php

namespace Localizator3\Test\Unit;

// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

use PHPUnit\Framework\TestCase;

// xPDO and MODX are not installed in the unit test environment. Load the real
// localizatorContent class (which extends xPDOSimpleObject); if the MODX vendor
// autoloader is not reachable, fall back to a minimal xPDO stub (no DB needed).
if (!class_exists(\xPDO\Om\xPDOSimpleObject::class)) {
    $xpdoSources = [
        dirname(__DIR__, 3) . '/core/vendor/autoload.php',
    ];
    foreach ($xpdoSources as $xpdoAutoload) {
        if (is_file($xpdoAutoload)) {
            require_once $xpdoAutoload;
            if (class_exists(\xPDO\Om\xPDOSimpleObject::class)) {
                break;
            }
        }
    }
    if (!class_exists(\xPDO\Om\xPDOSimpleObject::class)) {
        eval('namespace xPDO\Om; class xPDOSimpleObject { public function get($k, $format = null, $formatTemplate = null) { return null; } public function toArray($keyPrefix = "", $options = []) { return []; } }');
    }
}
if (!class_exists(\localizator3\localizatorContent::class)) {
    require_once dirname(__DIR__, 2)
        . '/core/components/localizator3/model/localizator3/localizatorContent.php';
}
if (!class_exists(\MODX\Revolution\modResource::class)) {
    eval('namespace MODX\Revolution; class modResource { public function get($k, $format = null, $formatTemplate = null) { return null; } }');
}
if (!class_exists(\modX::class)) {
    eval('class modX { public const LOG_LEVEL_ERROR = 1; }');
}
if (!class_exists(\MODX\Revolution\modX::class)) {
    eval('namespace MODX\\Revolution; class modX { public const LOG_LEVEL_ERROR = 1; }');
}

// Stub mSearch: not installed on the local stand.
if (!class_exists(\MSearch\MSearch::class)) {
    eval('namespace MSearch; class MSearch { public function index($id) {} }');
}

/**
 * Simulates MODX plugin invocation: $modx, $scriptProperties and
 * $modx->event->params are in scope for the included handler.
 */
final class OnSaveLocalizationHarness
{
    public $services;
    public $event;
    public $logs = [];
    public $options = [];
    public $objects = [];
    public $msearch;

    public function __construct($msearch, bool $hasMsearch = true)
    {
        $this->msearch = $msearch;
        $this->services = new OnSaveLocalizationServicesStub($this, $hasMsearch);
        $this->event = new OnSaveLocalizationEventStub();
    }

    public function getObject(string $class, int $id)
    {
        return $this->objects[$id] ?? null;
    }

    public function getOption($key, $options = null, $default = null)
    {
        return $this->options[$key] ?? $default;
    }

    public function log($level, $message, $target = '', $def = '', $file = '', $line = '')
    {
        $this->logs[] = [$level, $message];
    }

    public function run(array $params, array $scriptProperties = []): void
    {
        $modx = $this;
        $this->event->params = $params;
        include dirname(__DIR__, 2)
            . '/core/components/localizator3/elements/plugins/handlers/OnSaveLocalization.php';
    }
}

final class OnSaveLocalizationServicesStub
{
    private OnSaveLocalizationHarness $harness;
    private bool $hasMsearch;

    public function __construct(OnSaveLocalizationHarness $harness, bool $hasMsearch)
    {
        $this->harness = $harness;
        $this->hasMsearch = $hasMsearch;
    }

    public function has(string $name): bool
    {
        return $name === 'msearch' && $this->hasMsearch;
    }

    public function get(string $name)
    {
        return $name === 'msearch' ? $this->harness->msearch : null;
    }
}

final class OnSaveLocalizationEventStub
{
    public $params = [];
}

final class OnSaveLocalizationContentStub extends \localizator3\localizatorContent
{
    private array $fields;

    public function __construct(array $fields, ?\xPDO\xPDO $xpdo = null)
    {
        if ($xpdo !== null) {
            parent::__construct($xpdo);
        }
        $this->fields = $fields;
    }

    public function get($k, $format = null, $formatTemplate = null)
    {
        return $this->fields[$k] ?? null;
    }
}

final class OnSaveLocalizationResourceStub extends \MODX\Revolution\modResource
{
    private array $fields;

    public function __construct(array $fields, ?\xPDO\xPDO $xpdo = null)
    {
        if ($xpdo !== null) {
            parent::__construct($xpdo);
        }
        $this->fields = $fields;
    }

    public function get($k, $format = null, $formatTemplate = null)
    {
        return $this->fields[$k] ?? null;
    }
}

final class OnSaveLocalizationMSearchStub extends \MSearch\MSearch
{
    public array $indexed = [];
    public ?\Throwable $exception = null;

    public function index($id)
    {
        $this->indexed[] = (int)$id;
        if ($this->exception !== null) {
            throw $this->exception;
        }
    }
}

final class OnSaveLocalizationTest extends TestCase
{
    private function content(int $resourceId = 42): \localizator3\localizatorContent
    {
        return new OnSaveLocalizationContentStub(['id' => 7, 'resource_id' => $resourceId, 'key' => 'en']);
    }

    private function resource(array $overrides = []): \MODX\Revolution\modResource
    {
        return new OnSaveLocalizationResourceStub(array_merge([
            'id' => 42,
            'published' => true,
            'deleted' => false,
            'searchable' => true,
        ], $overrides));
    }

    private function harness(OnSaveLocalizationMSearchStub $msearch, bool $hasMsearch = true): OnSaveLocalizationHarness
    {
        $harness = new OnSaveLocalizationHarness($msearch, $hasMsearch);
        $harness->objects[42] = $this->resource();
        return $harness;
    }

    public function testMsearchNotAvailableDoesNotIndex(): void
    {
        $msearch = new OnSaveLocalizationMSearchStub();
        $harness = $this->harness($msearch, false);
        $harness->run(['localizatorContent' => $this->content()]);

        self::assertSame([], $msearch->indexed);
        self::assertSame([], $harness->logs);
    }

    public function testNonLocalizatorContentObjectDoesNotIndex(): void
    {
        $msearch = new OnSaveLocalizationMSearchStub();
        $harness = $this->harness($msearch);
        $harness->run(['object' => new \stdClass()]);

        self::assertSame([], $msearch->indexed);
    }

    public function testObjectFromScriptPropertiesIsAccepted(): void
    {
        $msearch = new OnSaveLocalizationMSearchStub();
        $harness = $this->harness($msearch);
        $content = $this->content();
        $harness->run([], ['object' => $content]);

        self::assertSame([42], $msearch->indexed);
    }

    /**
     * @dataProvider nonIndexableResourceProvider
     */
    public function testNonIndexableResourceDoesNotIndex(array $overrides): void
    {
        $msearch = new OnSaveLocalizationMSearchStub();
        $harness = $this->harness($msearch);
        $harness->objects[42] = $this->resource($overrides);
        $harness->run(['localizatorContent' => $this->content()]);

        self::assertSame([], $msearch->indexed);
    }

    public static function nonIndexableResourceProvider(): array
    {
        return [
            'unpublished' => [['published' => false]],
            'deleted' => [['deleted' => true]],
            'unsearchable' => [['searchable' => false]],
        ];
    }

    public function testMissingResourceDoesNotIndex(): void
    {
        $msearch = new OnSaveLocalizationMSearchStub();
        $harness = $this->harness($msearch);
        $harness->objects = [];
        $harness->run(['localizatorContent' => $this->content()]);

        self::assertSame([], $msearch->indexed);
    }

    public function testValidResourceIsIndexedOnce(): void
    {
        $msearch = new OnSaveLocalizationMSearchStub();
        $harness = $this->harness($msearch);
        $harness->run(['localizatorContent' => $this->content()]);

        self::assertSame([42], $msearch->indexed);
        self::assertSame([], $harness->logs);
    }

    public function testIndexExceptionIsLoggedAndDoesNotThrow(): void
    {
        $msearch = new OnSaveLocalizationMSearchStub();
        $msearch->exception = new \RuntimeException('index exploded');
        $harness = $this->harness($msearch);

        $harness->run(['localizatorContent' => $this->content()]);

        self::assertSame([42], $msearch->indexed);
        self::assertCount(1, $harness->logs);
        self::assertSame(\modX::LOG_LEVEL_ERROR, $harness->logs[0][0]);
        self::assertStringStartsWith('[Localizator3] mSearch auto-reindex failed', $harness->logs[0][1]);
        self::assertStringContainsString('42', $harness->logs[0][1]);
        self::assertStringContainsString('index exploded', $harness->logs[0][1]);
    }
}
// phpcs:enable PSR1.Classes.ClassDeclaration.MultipleClasses
