<?php

namespace Puleeno\Blogspot\ImageParams;

use InvalidArgumentException;

/**
 * Fluent builder for Blogger/Google image URLs.
 *
 * Usage:
 *   $url = BloggerImageUrlBuilder::fromUrl($bloggerUrl)
 *       ->square(1600)
 *       ->build();
 *
 *   $url = BloggerImageUrlBuilder::fromUrl($bloggerUrl)
 *       ->dimensions(480, 0)
 *       ->outputFormat('webp')
 *       ->quality(85)
 *       ->build();
 */
final class BloggerImageUrlBuilder
{
    /** @var BloggerImageUrl */
    private $url;

    private function __construct(BloggerImageUrl $url)
    {
        $this->url = $url;
    }

    /**
     * Start building from an existing Blogger/Google image URL.
     *
     * @throws InvalidArgumentException when the URL is not supported.
     */
    public static function fromUrl(string $url): self
    {
        $parsed = BloggerImageUrl::parse($url);
        if ($parsed === null) {
            throw new InvalidArgumentException('Not a supported Blogger/Google image URL: ' . $url);
        }
        return new self($parsed);
    }

    /**
     * Start from a URL string directly (aliases fromUrl()).
     */
    public static function create(string $url): self
    {
        return self::fromUrl($url);
    }

    public function square(int $px): self
    {
        $this->url = $this->url->withSquareSize($px);
        return $this;
    }

    public function dimensions(int $width, int $height, bool $crop = false, bool $noUpscale = false): self
    {
        $this->url = $this->url->withDimensions($width, $height, $crop, $noUpscale);
        return $this;
    }

    public function width(int $width): self
    {
        $this->url = $this->url->withWidth($width);
        return $this;
    }

    public function height(int $height): self
    {
        $this->url = $this->url->withHeight($height);
        return $this;
    }

    public function crop(string $mode = 'c'): self
    {
        $this->url = $this->url->withCrop($mode);
        return $this;
    }

    public function noUpscale(bool $enabled = true): self
    {
        $this->url = $this->url->withNoUpscale($enabled);
        return $this;
    }

    public function forceScale(bool $enabled = true): self
    {
        $this->url = $this->url->withForceScale($enabled);
        return $this;
    }

    public function outputFormat(string $format): self
    {
        $this->url = $this->url->withOutputFormat($format);
        return $this;
    }

    public function noWebp(bool $enabled = true): self
    {
        $this->url = $this->url->withNoWebp($enabled);
        return $this;
    }

    public function quality(int $quality): self
    {
        $this->url = $this->url->withQuality($quality);
        return $this;
    }

    public function lossy(bool $enabled = true): self
    {
        $this->url = $this->url->withLossy($enabled);
        return $this;
    }

    public function flipHorizontal(bool $enabled = true): self
    {
        $this->url = $this->url->withFlipHorizontal($enabled);
        return $this;
    }

    public function flipVertical(bool $enabled = true): self
    {
        $this->url = $this->url->withFlipVertical($enabled);
        return $this;
    }

    public function rotate(int $degrees): self
    {
        $this->url = $this->url->withRotate($degrees);
        return $this;
    }

    public function token(string $token): self
    {
        $this->url = $this->url->withToken($token);
        return $this;
    }

    public function withoutToken(string $name): self
    {
        $this->url = $this->url->withoutToken($name);
        return $this;
    }

    public function params(string $params): self
    {
        $this->url = $this->url->withParamString($params);
        return $this;
    }

    public function clearParams(): self
    {
        $this->url = $this->url->withoutParams();
        return $this;
    }

    public function url(): BloggerImageUrl
    {
        return $this->url;
    }

    public function build(): string
    {
        return $this->url->toString();
    }

    public function __toString(): string
    {
        return $this->build();
    }
}
