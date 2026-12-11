<?php

namespace Puleeno\Blogspot\ImageParams;

/**
 * Parser/serializer for Google (Blogger/Blogspot/googleusercontent) image
 * URL parameters, as documented in "Google/Blogger Image URL Parameters".
 *
 * A parameter string is a hyphen-joined list of tokens, e.g.
 * "w176-h176-n-o", "s1600", "w200-h100-c", "s800-rw-l85".
 * Some tokens carry a numeric suffix ("w176", "l85"), some a comma/equals
 * payload ("fcrop64=1,00008000ffffffff", "fSoften=600,50,80", "mm,dash").
 * Unknown tokens are preserved verbatim so they round-trip safely.
 */
final class ImageParams
{
    /**
     * Known parameter names (lowercase, case-sensitive as documented).
     * Used to tell a real parameter segment apart from a hash segment.
     *
     * @var string[]
     */
    private const KNOWN_NAMES = [
        // Resizing
        'w', 'h', 's', 'nu',
        // Cropping
        'c', 'cc', 'ci', 'p', 'pf', 'pp', 'n', 'fcrop64',
        // Editing
        'fh', 'fv', 'r', 'ba', 'br', 'b', 'bc', 'pd', 'pc', 'fSoften',
        // Output formats
        'rj', 'rp', 'rw', 'rwa', 'rg', 'rh', 'nw', 'g', 'fg', 'pg', 'd', 'ft', 'ng', 'lo', 'l', 'v',
        // Video
        'no', 'o', 'm', 'dv', 'mm', 'vm',
        // Various
        'e', 'ip', 'sm', 't', 'q',
        // Unsorted / misc
        'k', 'a', 'al', 'df', 'gd', 'il', 'iv', 'lf', 'md', 'mo', 'mv', 'nc', 'nd', 'ns', 'nt',
        'pa', 'rwu', 'sg', 'fm', 'cp', 'sc', 'vb', 'x', 'y', 'z',
    ];

    /** Parameter names that describe output format (mutually exclusive). */
    public const FORMAT_NAMES = ['rj', 'rp', 'rw', 'rwa', 'rg', 'rh'];

    /** Map of friendly format names to parameter tokens. */
    public const FORMAT_TOKENS = [
        'jpeg' => 'rj',
        'jpg' => 'rj',
        'png' => 'rp',
        'webp' => 'rw',
        'animated-webp' => 'rwa',
        'gif' => 'rg',
        'mp4' => 'rh',
    ];

    /** Valid crop mode tokens. */
    public const CROP_MODES = ['c', 'cc', 'ci', 'p', 'pf', 'pp', 'n'];

    /**
     * Split a parameter string into tokens.
     *
     * @return string[]
     */
    public static function parse(string $params): array
    {
        $params = trim($params, "- \t\n\r\0\x0B");
        if ($params === '') {
            return [];
        }
        $tokens = explode('-', $params);
        return array_values(array_filter($tokens, static function ($t) {
            return $t !== '';
        }));
    }

    /**
     * Join tokens into a parameter string.
     *
     * @param string[] $tokens
     */
    public static function build(array $tokens): string
    {
        return implode('-', $tokens);
    }

    /**
     * The name part of a token: leading letters of the token before any
     * digits/"="/" payload. E.g. "w176" -> "w", "s1600" -> "s",
     * "fcrop64=1,abc" -> "fcrop64", "fSoften=600,50,80" -> "fSoften",
     * "mm,dash" -> "mm".
     */
    public static function tokenName(string $token): string
    {
        $eq = strpos($token, '=');
        if ($eq !== false) {
            return substr($token, 0, $eq);
        }
        if (preg_match('/^[a-zA-Z]+/', $token, $m) === 1) {
            return $m[0];
        }
        return $token;
    }

    /**
     * Whether a string looks like a parameter string (every hyphen token
     * has a known parameter name). Used to distinguish a parameter segment
     * (e.g. "s320") from a hash segment in a URL path.
     */
    public static function isParamString(string $value): bool
    {
        if ($value === '' || strpos($value, '.') !== false) {
            return false;
        }
        foreach (self::parse($value) as $token) {
            if (!in_array(self::tokenName($token), self::KNOWN_NAMES, true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether a parameter string is present (non-empty after trimming).
     */
    public static function isPresent(string $params): bool
    {
        return trim($params, '-') !== '';
    }

    /**
     * Index of the first token with the given name, or -1.
     *
     * @param string[] $tokens
     */
    public static function indexOf(array $tokens, string $name): int
    {
        foreach ($tokens as $i => $token) {
            if (self::tokenName($token) === $name) {
                return (int)$i;
            }
        }
        return -1;
    }

    /**
     * Remove all tokens with any of the given names.
     *
     * @param string[] $tokens
     * @param string[] $names
     * @return string[]
     */
    public static function withoutNames(array $tokens, array $names): array
    {
        return array_values(array_filter($tokens, static function ($token) use ($names) {
            return !in_array(self::tokenName($token), $names, true);
        }));
    }

    /**
     * Replace the first token named $name with $newToken (keeping position),
     * remove any duplicate tokens with the same name, or append when absent.
     *
     * @param string[] $tokens
     * @return string[]
     */
    public static function withToken(array $tokens, string $name, string $newToken): array
    {
        $result = [];
        $placed = false;
        foreach ($tokens as $token) {
            if (self::tokenName($token) === $name) {
                if (!$placed) {
                    $result[] = $newToken;
                    $placed = true;
                }
                continue;
            }
            $result[] = $token;
        }
        if (!$placed) {
            $result[] = $newToken;
        }
        return $result;
    }

    /**
     * Format token for a friendly format name, or null when unknown.
     */
    public static function formatToken(string $format): ?string
    {
        $key = strtolower(trim($format));
        return self::FORMAT_TOKENS[$key] ?? null;
    }
}
