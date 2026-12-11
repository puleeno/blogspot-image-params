<?php

namespace Puleeno\Blogspot\ImageParams;

use InvalidArgumentException;

/**
 * Immutable value object for a Google/Blogger image URL.
 *
 * Two URL shapes are supported (see "Google/Blogger Image URL Parameters"):
 *
 * 1. Path-segment style (blogger.googleusercontent.com, *.bp.blogspot.com):
 *    https://blogger.googleusercontent.com/img/b/R29vZ2xl/{hash}/s320/file.jpeg
 *    https://2.bp.blogspot.com/-{hash}/{id}/{hash}/{hash}/s1600/005.png
 *    The parameter string is the path segment right before the file name.
 *
 * 2. Suffix style (lh*.googleusercontent.com):
 *    https://lh3.googleusercontent.com/{hash}=w176-h176-n-o
 *    The parameter string follows the final "=" of the last segment.
 *
 * All `with*()` methods return a new instance; the original is unchanged.
 * Unknown parameter tokens are preserved verbatim, so parse -> modify ->
 * build round-trips safely.
 */
final class BloggerImageUrl
{
    public const STYLE_PATH = 'path';
    public const STYLE_SUFFIX = 'suffix';

    /** @var string */
    private $scheme;
    /** @var string */
    private $host;
    /** @var string path prefix before params/filename (path style) e.g. "/img/b/R29vZ2xl/{hash}" */
    private $basePath;
    /** @var string file name segment (path style), "" for suffix style */
    private $filename;
    /** @var string hash segment (suffix style), without trailing "=" padding */
    private $hashSegment;
    /** @var string */
    private $style;
    /** @var string[] */
    private $tokens;
    /** @var string query string including leading "?", or "" */
    private $query;
    /** @var string fragment including leading "#", or "" */
    private $fragment;
    /** @var int port (0 = default) */
    private $port;

    private function __construct(
        string $scheme,
        string $host,
        int $port,
        string $basePath,
        string $filename,
        string $hashSegment,
        string $style,
        array $tokens,
        string $query,
        string $fragment
    ) {
        $this->scheme = $scheme;
        $this->host = $host;
        $this->port = $port;
        $this->basePath = $basePath;
        $this->filename = $filename;
        $this->hashSegment = $hashSegment;
        $this->style = $style;
        $this->tokens = array_values($tokens);
        $this->query = $query;
        $this->fragment = $fragment;
    }

    /**
     * Whether the URL points to a Google image host this SDK understands.
     */
    public static function isBloggerImageUrl(string $url): bool
    {
        return self::parse($url) !== null;
    }

    /**
     * Parse a URL, or return null when it is not a supported Google/Blogger
     * image URL.
     */
    public static function parse(string $url): ?self
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        $parts = parse_url($url);
        if ($parts === false || empty($parts['host']) || empty($parts['scheme'])) {
            return null;
        }
        $host = strtolower((string)$parts['host']);
        if (!self::isGoogleImageHost($host)) {
            return null;
        }
        $scheme = strtolower((string)$parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            return null;
        }
        $port = isset($parts['port']) ? (int)$parts['port'] : 0;
        $path = isset($parts['path']) ? (string)$parts['path'] : '';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';
        $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

        // Path-segment style: .../{params}/{file.ext}
        $pathStyle = self::parsePathStyle($scheme, $host, $port, $path, $query, $fragment);
        if ($pathStyle !== null) {
            return $pathStyle;
        }

        // Suffix style: .../{hash}[={params}]
        return self::parseSuffixStyle($scheme, $host, $port, $path, $query, $fragment);
    }

    private static function isGoogleImageHost(string $host): bool
    {
        if ($host === 'googleusercontent.com' || substr($host, -strlen('.googleusercontent.com')) === '.googleusercontent.com') {
            return true;
        }
        if ($host === 'blogspot.com' || substr($host, -strlen('.bp.blogspot.com')) === '.bp.blogspot.com' || substr($host, -strlen('.blogspot.com')) === '.blogspot.com') {
            return true;
        }
        return false;
    }

    private static function parsePathStyle(string $scheme, string $host, int $port, string $path, string $query, string $fragment): ?self
    {
        $path = '/' . ltrim($path, '/');
        $segments = explode('/', $path);
        // explode() on "/a/b" gives ["", "a", "b"]; drop the leading empty one.
        array_shift($segments);
        if (count($segments) < 1) {
            return null;
        }
        $filename = (string)end($segments);
        // Path style requires a file name with an extension.
        if ($filename === '' || strpos($filename, '.') === false) {
            return null;
        }
        $rest = array_slice($segments, 0, -1);
        $tokens = [];
        if (!empty($rest)) {
            $candidate = (string)end($rest);
            if (ImageParams::isParamString($candidate)) {
                $tokens = ImageParams::parse($candidate);
                array_pop($rest);
            }
        }
        $basePath = '/' . implode('/', $rest);
        if ($basePath === '/') {
            $basePath = '';
        }
        return new self($scheme, $host, $port, $basePath, $filename, '', self::STYLE_PATH, $tokens, $query, $fragment);
    }

    private static function parseSuffixStyle(string $scheme, string $host, int $port, string $path, string $query, string $fragment): ?self
    {
        $segments = explode('/', '/' . ltrim($path, '/'));
        array_shift($segments);
        if (count($segments) < 1) {
            return null;
        }
        $last = (string)end($segments);
        if ($last === '') {
            return null;
        }
        $tokens = [];
        $hash = $last;
        $eqPos = strpos($last, '=');
        if ($eqPos !== false) {
            $suffix = substr($last, $eqPos + 1);
            if (ImageParams::isParamString($suffix)) {
                $tokens = ImageParams::parse($suffix);
                $hash = substr($last, 0, $eqPos);
            } else {
                // Trailing "=" padding with no params, or an unrecognised
                // suffix: treat the whole segment as the hash (sans padding).
                $hash = rtrim($last, '=');
            }
        }
        $dirSegments = array_slice($segments, 0, -1);
        $basePath = $dirSegments ? '/' . implode('/', $dirSegments) : '';
        return new self($scheme, $host, $port, $basePath, '', $hash, self::STYLE_SUFFIX, $tokens, $query, $fragment);
    }

    // ------------------------------------------------------------------
    // Accessors
    // ------------------------------------------------------------------

    public function host(): string
    {
        return $this->host;
    }

    public function style(): string
    {
        return $this->style;
    }

    public function filename(): string
    {
        return $this->filename;
    }

    /**
     * Current parameter tokens.
     *
     * @return string[]
     */
    public function params(): array
    {
        return $this->tokens;
    }

    /**
     * Current parameter string ("s320", "w176-h176-n-o", ...), "" when none.
     */
    public function paramString(): string
    {
        return ImageParams::build($this->tokens);
    }

    public function hasParams(): bool
    {
        return !empty($this->tokens);
    }

    /**
     * The URL with all image parameters removed (base image URL).
     */
    public function baseUrl(): string
    {
        $clone = clone $this;
        $clone->tokens = [];
        return $clone->toString();
    }

    public function toString(): string
    {
        $authority = $this->scheme . '://' . $this->host;
        if ($this->port > 0) {
            $authority .= ':' . $this->port;
        }
        $params = $this->paramString();
        if ($this->style === self::STYLE_SUFFIX) {
            $segment = $this->hashSegment . ($params !== '' ? '=' . $params : '');
            $path = $this->basePath . '/' . $segment;
        } else {
            $path = $this->basePath;
            if ($params !== '') {
                $path .= '/' . $params;
            }
            $path .= '/' . $this->filename;
        }
        return $authority . $path . $this->query . $this->fragment;
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    // ------------------------------------------------------------------
    // Immutable withers
    // ------------------------------------------------------------------

    private function withTokens(array $tokens): self
    {
        $clone = clone $this;
        $clone->tokens = array_values($tokens);
        return $clone;
    }

    /**
     * Replace all tokens with exactly the given parameter string.
     */
    public function withParamString(string $params): self
    {
        return $this->withTokens(ImageParams::parse($params));
    }

    /**
     * Remove all parameters (equivalent to baseUrl() but still an object).
     */
    public function withoutParams(): self
    {
        return $this->withTokens([]);
    }

    /**
     * Add/replace a single token by name (generic escape hatch).
     */
    public function withToken(string $token): self
    {
        $name = ImageParams::tokenName($token);
        return $this->withTokens(ImageParams::withToken($this->tokens, $name, $token));
    }

    /**
     * Remove every token with the given name.
     */
    public function withoutToken(string $name): self
    {
        return $this->withTokens(ImageParams::withoutNames($this->tokens, [$name]));
    }

    /**
     * Fit the image into a square of $px x $px ("s#" parameter), preserving
     * aspect ratio. Replaces any existing w/h/s sizing tokens. Google does
     * not upscale smaller images by default for resize-only requests.
     */
    public function withSquareSize(int $px): self
    {
        if ($px < 0) {
            throw new InvalidArgumentException('Square size must be >= 0.');
        }
        $tokens = ImageParams::withoutNames($this->tokens, ['w', 'h', 's']);
        $tokens[] = 's' . $px;
        return $this->withTokens($tokens);
    }

    /**
     * Set explicit width/height ("w#"/"h#"). Zero values are skipped.
     * With $crop = true a "c" crop token is added (grow to fill w×h);
     * otherwise an existing "c" token is removed.
     */
    public function withDimensions(int $width, int $height, bool $crop = false, bool $noUpscale = false): self
    {
        // Explicit dimensions replace any square-size ("s#") sizing too.
        $tokens = ImageParams::withoutNames($this->tokens, ['w', 'h', 's']);
        if ($width > 0) {
            $tokens[] = 'w' . $width;
        }
        if ($height > 0) {
            $tokens[] = 'h' . $height;
        }
        if ($crop) {
            if (ImageParams::indexOf($tokens, 'c') === -1) {
                $tokens[] = 'c';
            }
        } else {
            $tokens = ImageParams::withoutNames($tokens, ['c']);
        }
        $result = $this->withTokens($tokens);
        return $noUpscale ? $result->withNoUpscale(true) : $result;
    }

    public function withWidth(int $width): self
    {
        if ($width < 0) {
            throw new InvalidArgumentException('Width must be >= 0.');
        }
        return $this->withTokens(ImageParams::withToken($this->tokens, 'w', 'w' . $width));
    }

    public function withHeight(int $height): self
    {
        if ($height < 0) {
            throw new InvalidArgumentException('Height must be >= 0.');
        }
        return $this->withTokens(ImageParams::withToken($this->tokens, 'h', 'h' . $height));
    }

    /**
     * Crop token: c, cc, ci, p, pf, pp or n (see docs). Replaces other crop
     * mode tokens.
     */
    public function withCrop(string $mode = 'c'): self
    {
        if (!in_array($mode, ImageParams::CROP_MODES, true)) {
            throw new InvalidArgumentException('Invalid crop mode: ' . $mode);
        }
        $tokens = ImageParams::withoutNames($this->tokens, ImageParams::CROP_MODES);
        $tokens[] = $mode;
        return $this->withTokens($tokens);
    }

    public function withoutCrop(): self
    {
        return $this->withTokens(ImageParams::withoutNames($this->tokens, ImageParams::CROP_MODES));
    }

    /**
     * "nu": do not upscale images smaller than requested.
     */
    public function withNoUpscale(bool $enabled = true): self
    {
        if (!$enabled) {
            return $this->withoutToken('nu');
        }
        return $this->withTokens(ImageParams::withToken($this->tokens, 'nu', 'nu'));
    }

    /**
     * "s": force scaling ignoring aspect ratio. Requires both w and h to be
     * explicitly set; ignores "nu".
     */
    public function withForceScale(bool $enabled = true): self
    {
        if (!$enabled) {
            return $this->withTokens(ImageParams::withoutNames($this->tokens, ['s']));
        }
        // Remove any "s#" square token first; the bare "s" is distinct.
        $tokens = array_values(array_filter($this->tokens, static function ($t) {
            return $t !== 's' && ImageParams::tokenName($t) !== 's';
        }));
        $tokens[] = 's';
        return $this->withTokens($tokens);
    }

    /**
     * Output format: jpeg (rj), png (rp), webp (rw), animated-webp (rwa),
     * gif (rg) or mp4 (rh). Replaces any existing format token.
     */
    public function withOutputFormat(string $format): self
    {
        $token = ImageParams::formatToken($format);
        if ($token === null) {
            throw new InvalidArgumentException('Unsupported output format: ' . $format);
        }
        $tokens = ImageParams::withoutNames($this->tokens, ImageParams::FORMAT_NAMES);
        $tokens[] = $token;
        return $this->withTokens($tokens);
    }

    /**
     * "nw": disable WebP output even when requested with "rw".
     */
    public function withNoWebp(bool $enabled = true): self
    {
        if (!$enabled) {
            return $this->withoutToken('nw');
        }
        return $this->withTokens(ImageParams::withToken($this->tokens, 'nw', 'nw'));
    }

    /**
     * "l#": lossy compression quality level (1-100). Only meaningful with an
     * explicit output format for jpg/webp.
     */
    public function withQuality(int $quality): self
    {
        $quality = max(1, min(100, $quality));
        return $this->withTokens(ImageParams::withToken($this->tokens, 'l', 'l' . $quality));
    }

    /**
     * "lo": force lossy conversion.
     */
    public function withLossy(bool $enabled = true): self
    {
        if (!$enabled) {
            return $this->withoutToken('lo');
        }
        return $this->withTokens(ImageParams::withToken($this->tokens, 'lo', 'lo'));
    }

    public function withFlipHorizontal(bool $enabled = true): self
    {
        if (!$enabled) {
            return $this->withoutToken('fh');
        }
        return $this->withTokens(ImageParams::withToken($this->tokens, 'fh', 'fh'));
    }

    public function withFlipVertical(bool $enabled = true): self
    {
        if (!$enabled) {
            return $this->withoutToken('fv');
        }
        return $this->withTokens(ImageParams::withToken($this->tokens, 'fv', 'fv'));
    }

    /**
     * "r#": rotate by 90, 180 or 270 degrees.
     */
    public function withRotate(int $degrees): self
    {
        if (!in_array($degrees, [90, 180, 270], true)) {
            throw new InvalidArgumentException('Rotation must be 90, 180 or 270 degrees.');
        }
        return $this->withTokens(ImageParams::withToken($this->tokens, 'r', 'r' . $degrees));
    }

    public function withoutRotate(): self
    {
        return $this->withoutToken('r');
    }
}
