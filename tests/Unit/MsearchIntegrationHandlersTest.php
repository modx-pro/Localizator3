<?php

namespace Localizator3\Test\Unit;

// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

use PHPUnit\Framework\TestCase;

if (!class_exists(\xPDO\Om\xPDOSimpleObject::class)) {
    $xpdoAutoload = dirname(__DIR__, 3) . '/core/vendor/autoload.php';
    if (is_file($xpdoAutoload)) {
        require_once $xpdoAutoload;
    }
    if (!class_exists(\xPDO\Om\xPDOSimpleObject::class)) {
        eval('namespace xPDO\Om; class xPDOSimpleObject { public function get($k, $format = null, $formatTemplate = null) { return null; } public function toArray($keyPrefix = "", $options = []) { return []; } }');
    }
}
if (!class_exists(\localizator3\localizatorContent::class)) {
    require_once dirname(__DIR__, 2)
        . '/core/components/localizator3/model/localizator3/localizatorContent.php';
}
if (!class_exists(\localizator3\localizatorLanguage::class)) {
    require_once dirname(__DIR__, 2)
        . '/core/components/localizator3/model/localizator3/localizatorLanguage.php';
}
if (!class_exists(\MODX\Revolution\modResource::class)) {
    eval('namespace MODX\Revolution;
    class modResource {
        public function get($k, $format = null, $formatTemplate = null) { return null; }
        public function set($k, $v) { return false; }
        public function toArray($keyPrefix = "", $options = []) { return []; }
    }');
}
if (!class_exists(\modX::class)) {
    eval('class modX { public const LOG_LEVEL_ERROR = 1; }');
}
if (!class_exists(\localizator::class)) {
    eval('class localizator {
        public function isDefaultFromResource() { return false; }
        public function getDefaultLanguageKey() { return "ru"; }
    }');
}

final class MsearchHandlersModxStub
{
    public $event;
    public array $contentFields = ['id', 'resource_id', 'key', 'pagetitle', 'description', 'content'];
    public array $languages = ['ru', 'en'];
    public array $contents = [];
    public bool $defaultFromResource = false;
    public array $options = [];

    public function __construct()
    {
        $this->event = new MsearchHandlersEventStub();
    }

    public function getFields(string $class): array
    {
        return array_fill_keys($this->contentFields, '');
    }

    public function getCollection(string $class, array $criteria = []): array
    {
        if ($class === \localizator3\localizatorLanguage::class) {
            return array_map(
                static fn (string $key) => new MsearchHandlersLanguageStub($key),
                $this->languages
            );
        }
        if ($class === \localizator3\localizatorContent::class) {
            return $this->contents;
        }
        return [];
    }

    public function getOption($key, $options = null, $default = null)
    {
        return $this->options[$key] ?? $default;
    }

    public function getService($name, $class = null, $path = null)
    {
        return new MsearchHandlersLocalizatorStub($this);
    }
}

final class MsearchHandlersEventStub
{
    public array $params = [];
}

final class MsearchHandlersLocalizatorStub extends \localizator
{
    private MsearchHandlersModxStub $modx;

    public function __construct(MsearchHandlersModxStub $modx)
    {
        $this->modx = $modx;
    }

    public function isDefaultFromResource()
    {
        return (bool)$this->modx->getOption('localizator3_default_from_resource', null, false);
    }
}

final class MsearchHandlersLanguageStub extends \localizator3\localizatorLanguage
{
    private string $key;

    public function __construct(string $key)
    {
        $this->key = $key;
    }

    public function get($k, $format = null, $formatTemplate = null)
    {
        return $k === 'key' ? $this->key : null;
    }
}

final class MsearchHandlersContentStub extends \localizator3\localizatorContent
{
    private array $fields;

    public function __construct(array $fields)
    {
        $this->fields = $fields;
    }

    public function get($k, $format = null, $formatTemplate = null)
    {
        return $this->fields[$k] ?? null;
    }

    public function toArray($keyPrefix = '', $rawValues = false, $excludeLazy = false, $includeRelated = false)
    {
        return $this->fields;
    }
}

final class MsearchHandlersResourceStub extends \MODX\Revolution\modResource
{
    private array $fields;
    public array $changed = [];

    public function __construct(array $fields = [])
    {
        $this->fields = $fields;
    }

    public function get($k, $format = null, $formatTemplate = null)
    {
        return $this->fields[$k] ?? null;
    }

    public function set($k, $v)
    {
        $this->changed[$k] = $v;
        $this->fields[$k] = $v;
        return true;
    }

    public function toArray($keyPrefix = '', $options = [])
    {
        return $this->fields;
    }
}

final class MsearchIntegrationHandlersTest extends TestCase
{
    private string $handlerDir;

    protected function setUp(): void
    {
        $this->handlerDir = dirname(__DIR__, 2)
            . '/core/components/localizator3/elements/plugins/handlers/';
    }

    private function includeHandler(string $name, MsearchHandlersModxStub $modx, array &$scriptProperties): void
    {
        include $this->handlerDir . $name . '.php';
    }

    public function testGetWorkFieldsExpandsByReferenceArray(): void
    {
        $modx = new MsearchHandlersModxStub();
        $scriptProperties = [
            'fields' => ['pagetitle' => 3, 'content' => 1, 'comment' => 1],
            'resource' => new MsearchHandlersResourceStub(),
        ];
        $modx->event->params = [
            'fields' => &$scriptProperties['fields'],
            'resource' => $scriptProperties['resource'],
        ];

        $this->includeHandler('mseOnGetWorkFields', $modx, $scriptProperties);

        self::assertSame(3, $scriptProperties['fields']['ru-pagetitle']);
        self::assertSame(1, $scriptProperties['fields']['en-content']);
        self::assertArrayNotHasKey('ru-comment', $scriptProperties['fields']);
    }

    public function testGetWorkFieldsParsesCommaString(): void
    {
        $modx = new MsearchHandlersModxStub();
        $scriptProperties = [
            'fields' => 'pagetitle:5, content:2, comment:1',
            'resource' => new MsearchHandlersResourceStub(),
        ];
        $modx->event->params = [
            'fields' => &$scriptProperties['fields'],
            'resource' => $scriptProperties['resource'],
        ];

        $this->includeHandler('mseOnGetWorkFields', $modx, $scriptProperties);

        self::assertSame(['pagetitle' => 5, 'content' => 2, 'comment' => 1], array_slice($scriptProperties['fields'], 0, 3, true));
        self::assertSame(5, $scriptProperties['fields']['ru-pagetitle']);
        self::assertSame(2, $scriptProperties['fields']['en-content']);
    }

    public function testGetWorkFieldsIgnoresEmptyFields(): void
    {
        $modx = new MsearchHandlersModxStub();
        $scriptProperties = ['fields' => [], 'resource' => new MsearchHandlersResourceStub()];
        $modx->event->params = ['fields' => &$scriptProperties['fields']];

        $this->includeHandler('mseOnGetWorkFields', $modx, $scriptProperties);

        self::assertSame([], $scriptProperties['fields']);
    }

    public function testBeforeIndexPopulatesLocalizedFieldsOnResource(): void
    {
        $modx = new MsearchHandlersModxStub();
        $resource = new MsearchHandlersResourceStub(['id' => 42, 'pagetitle' => 'Главная']);
        $modx->contents = [
            new MsearchHandlersContentStub([
                'resource_id' => 42,
                'key' => 'en',
                'pagetitle' => 'Home',
                'description' => 'Welcome',
                'content' => '',
            ]),
        ];
        $scriptProperties = ['resource' => $resource, 'adapter' => new \stdClass()];
        $modx->event->params = $scriptProperties;

        $this->includeHandler('mseOnBeforeIndex', $modx, $scriptProperties);

        self::assertSame('Home', $resource->get('en-pagetitle'));
        self::assertSame('Welcome', $resource->get('en-description'));
        self::assertArrayNotHasKey('en-content', $resource->changed);
        self::assertArrayNotHasKey('ru-pagetitle', $resource->changed);
    }

    public function testBeforeIndexFallsBackToResourceFieldsForDefaultLanguage(): void
    {
        $modx = new MsearchHandlersModxStub();
        $modx->options['localizator3_default_from_resource'] = true;
        $modx->contents = [];
        $resource = new MsearchHandlersResourceStub(['id' => 42, 'pagetitle' => 'Главная', 'description' => 'Описание']);
        $scriptProperties = ['resource' => $resource];
        $modx->event->params = $scriptProperties;

        $this->includeHandler('mseOnBeforeIndex', $modx, $scriptProperties);

        self::assertSame('Главная', $resource->get('ru-pagetitle'));
        self::assertSame('Описание', $resource->get('ru-description'));
    }

    public function testBeforeIndexHonoursLegacyFieldsFilter(): void
    {
        $modx = new MsearchHandlersModxStub();
        $resource = new MsearchHandlersResourceStub(['id' => 42]);
        $modx->contents = [
            new MsearchHandlersContentStub([
                'resource_id' => 42,
                'key' => 'en',
                'pagetitle' => 'Home',
                'description' => 'Welcome',
            ]),
        ];
        $scriptProperties = ['resource' => $resource];
        $modx->event->params = [
            'resource' => $resource,
            'fields' => ['en-pagetitle' => 3],
        ];

        $this->includeHandler('mseOnBeforeIndex', $modx, $scriptProperties);

        self::assertSame('Home', $resource->get('en-pagetitle'));
        self::assertArrayNotHasKey('en-description', $resource->changed);
    }
}
// phpcs:enable PSR1.Classes.ClassDeclaration.MultipleClasses
