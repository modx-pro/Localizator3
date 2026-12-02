<?php

/**
 * Version comparison for the VueTools dependency.
 *
 * Kept in one place so the transport resolver and the manager UI accept the
 * same versions. The release suffix (-pl, -beta) is informational only.
 */
class localizator3VuetoolsVersion
{
    /** @var string */
    public const MINIMUM = '1.1.2-pl';

    /**
     * @param string|null $version e.g. 1.2.1-pl or 1.1.2
     * @return bool
     */
    public static function isSupported($version)
    {
        return self::compare($version, self::MINIMUM) >= 0;
    }

    /**
     * Compare two versions by their numeric major.minor.patch parts.
     * Returns -1, 0 or 1; non-numeric parts are treated as 0.
     *
     * @param string|null $left
     * @param string|null $right
     * @return int
     */
    public static function compare($left, $right)
    {
        $a = self::parts($left);
        $b = self::parts($right);
        for ($i = 0; $i < 3; $i++) {
            if ($a[$i] === $b[$i]) {
                continue;
            }
            return $a[$i] < $b[$i] ? -1 : 1;
        }
        return 0;
    }

    /**
     * @param string|null $version
     * @return int[]
     */
    public static function parts($version)
    {
        $version = (string)$version;
        $version = preg_replace('/-.*$/', '', $version);
        $numbers = explode('.', $version);
        return [
            (int)($numbers[0] ?? 0),
            (int)($numbers[1] ?? 0),
            (int)($numbers[2] ?? 0),
        ];
    }
}
