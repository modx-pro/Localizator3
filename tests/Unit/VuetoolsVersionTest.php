<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/core/components/localizator3/model/localizator3/vuetoolsversion.class.php';

final class VuetoolsVersionTest extends TestCase
{
    /**
     * @dataProvider supportedProvider
     */
    public function testSupportedVersions($version, bool $expected): void
    {
        self::assertSame($expected, localizator3VuetoolsVersion::isSupported($version));
    }

    public static function supportedProvider(): array
    {
        return [
            'minimum with release' => ['1.1.2-pl', true],
            'minimum without release' => ['1.1.2', true],
            'newer patch' => ['1.1.3-pl', true],
            'newer minor' => ['1.2.0-pl', true],
            'newer major' => ['2.0.0-pl', true],
            'older patch' => ['1.1.1-pl', false],
            'older minor' => ['1.0.9-pl', false],
            'older major' => ['0.9.9-pl', false],
            'missing' => [null, false],
            'garbage' => ['unknown', false],
        ];
    }

    public function testCompareIgnoresReleaseSuffix(): void
    {
        self::assertSame(0, localizator3VuetoolsVersion::compare('1.2.1-pl', '1.2.1-beta'));
        self::assertSame(-1, localizator3VuetoolsVersion::compare('1.1.2', '1.1.3'));
        self::assertSame(1, localizator3VuetoolsVersion::compare('1.2.0', '1.1.9'));
    }
}
