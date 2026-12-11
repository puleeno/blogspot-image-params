# blogspot-image-params

Parse and build [Google/Blogger image URL parameters](https://blogger.googleusercontent.com/...) — the `s1600`, `w176-h176-n-o`, `w200-h100-c`, `rw-l85` style tokens used by Blogger/Blogspot and googleusercontent.com image URLs.

Based on the community documentation *"Google/Blogger Image URL Parameters"* (resizing, cropping, editing, output formats, video and misc parameters).

## Supported URL shapes

Path-segment style (Blogger/Blogspot):

```
https://blogger.googleusercontent.com/img/b/R29vZ2xl/{hash}/s320/photo.jpeg
https://2.bp.blogspot.com/-{hash}/{id}/{hash}/{hash}/s1600/005.png
```

Suffix style (lh*.googleusercontent.com):

```
https://lh3.googleusercontent.com/{hash}=w176-h176-n-o
```

Unknown parameter tokens are preserved verbatim, so parse → modify → build round-trips safely.

## Usage

Immutable value object:

```php
use Puleeno\Blogspot\ImageParams\BloggerImageUrl;

$url = BloggerImageUrl::parse($bloggerUrl);
if ($url !== null) {
    $full     = $url->withSquareSize(1600)->toString();         // .../s1600/photo.jpeg
    $medium   = $url->withSquareSize(480)->toString();          // .../s480/photo.jpeg
    $thumb    = $url->withSquareSize(150)->toString();          // .../s150/photo.jpeg
    $cropped  = $url->withDimensions(150, 150, true)->toString(); // .../w150-h150-c/photo.jpeg
    $webp     = $url->withSquareSize(800)->withOutputFormat('webp')->withQuality(85)->toString();
    $base     = $url->baseUrl();                                // parameters stripped
}
```

Fluent builder:

```php
use Puleeno\Blogspot\ImageParams\BloggerImageUrlBuilder;

$built = BloggerImageUrlBuilder::fromUrl($bloggerUrl)
    ->dimensions(480, 0)
    ->outputFormat('webp')
    ->quality(85)
    ->build();
```

Available operations: `withSquareSize` (s#), `withDimensions`/`withWidth`/`withHeight` (w#/h#), `withCrop` (c/cc/ci/p/pf/pp/n), `withNoUpscale` (nu), `withForceScale` (s), `withOutputFormat` (rj/rp/rw/rwa/rg/rh), `withNoWebp` (nw), `withQuality` (l#), `withLossy` (lo), `withFlipHorizontal`/`withFlipVertical` (fh/fv), `withRotate` (r90/r180/r270), plus generic `withToken`/`withoutToken`/`withParamString` escape hatches.

`BloggerImageUrl::isBloggerImageUrl($url)` checks whether a URL belongs to a supported Google image host.

## Tests

```bash
composer test   # or: php tests/run-tests.php
```

## Requirements

PHP >= 7.4, no dependencies.
