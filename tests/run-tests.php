<?php
/**
 * Standalone tests for puleeno/blogspot-image-params.
 * Run: php tests/run-tests.php   (exit code 0 = all pass)
 */

spl_autoload_register(static function ($class) {
    $prefix = 'Puleeno\\Blogspot\\ImageParams\\';
    if (strncmp($class, $prefix, strlen($prefix)) === 0) {
        $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

use Puleeno\Blogspot\ImageParams\BloggerImageUrl;
use Puleeno\Blogspot\ImageParams\BloggerImageUrlBuilder;
use Puleeno\Blogspot\ImageParams\ImageParams;

$failures = 0;
$count = 0;
function check($label, $actual, $expected)
{
    global $failures, $count;
    $count++;
    if ($actual !== $expected) {
        $failures++;
        fwrite(STDERR, "FAIL: {$label}\n  expected: " . var_export($expected, true) . "\n  actual:   " . var_export($actual, true) . "\n");
    }
}

$BLOGGER = 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEjn1J_jHDLlr9S8MEG-79ASyvPub90XLOjEdrUgXcR77-zh42l-Gm_lXA2QDpy55qw8TQOZs48rKgaN-l-xluXBmxu8I4WPdS4rRfKZTTExqSwpQNZCcw2Z9tev92CXhDvTNKBN8wGmi7DaOBcPfsDjhEIJwyMPy869esjAKWDzKVU_ph_At9sEMyT7g4ac/s320/wpoa_26461_full.jpeg';
$BP = 'https://2.bp.blogspot.com/-OF7u67HQE1M/VHc8S8qJTDI/AAAAAAAACxI/UD-11c63diQ/s1600/005.png';
$LH3 = 'https://lh3.googleusercontent.com/Jvmz11cLrvNIHG_LWjVO9B-UV2IN4Cfk1pycbhWZl6IriMgCAGCOFuBRtoHaiZ6xeVGqCugZcCql=w176-h176-n-o';
$LH3_BARE = 'https://lh3.googleusercontent.com/Jvmz11cLrvNIHG_LWjVO9B-UV2IN4Cfk1pycbhWZl6IriMgCAGCOFuBRtoHaiZ6xeVGqCugZcCql=';

// --- Recognition -------------------------------------------------------
check('blogger url recognised', BloggerImageUrl::isBloggerImageUrl($BLOGGER), true);
check('bp.blogspot recognised', BloggerImageUrl::isBloggerImageUrl($BP), true);
check('lh3 recognised', BloggerImageUrl::isBloggerImageUrl($LH3), true);
check('lh3 bare recognised', BloggerImageUrl::isBloggerImageUrl($LH3_BARE), true);
check('non-google rejected', BloggerImageUrl::isBloggerImageUrl('https://example.com/s320/photo.jpg'), false);
check('local wp upload rejected', BloggerImageUrl::isBloggerImageUrl('https://nghesachxua.localhost/wp-content/uploads/2026/01/photo-300x450.jpeg'), false);
check('empty rejected', BloggerImageUrl::isBloggerImageUrl(''), false);

// --- Parse -------------------------------------------------------------
$p = BloggerImageUrl::parse($BLOGGER);
check('blogger style path', $p->style(), BloggerImageUrl::STYLE_PATH);
check('blogger params s320', $p->paramString(), 's320');
check('blogger filename', $p->filename(), 'wpoa_26461_full.jpeg');
check('blogger roundtrip', $p->toString(), $BLOGGER);
check('blogger baseUrl', $p->baseUrl(), str_replace('/s320/', '/', $BLOGGER));

$p2 = BloggerImageUrl::parse($BP);
check('bp roundtrip', $p2->toString(), $BP);
check('bp square replace', $p2->withSquareSize(800)->toString(), str_replace('/s1600/', '/s800/', $BP));

$p3 = BloggerImageUrl::parse($LH3);
check('lh3 style suffix', $p3->style(), BloggerImageUrl::STYLE_SUFFIX);
check('lh3 params', $p3->paramString(), 'w176-h176-n-o');
check('lh3 roundtrip', $p3->toString(), $LH3);
check('lh3 baseUrl', $p3->baseUrl(), 'https://lh3.googleusercontent.com/Jvmz11cLrvNIHG_LWjVO9B-UV2IN4Cfk1pycbhWZl6IriMgCAGCOFuBRtoHaiZ6xeVGqCugZcCql');
check('lh3 bare params empty', BloggerImageUrl::parse($LH3_BARE)->paramString(), '');
check('lh3 bare roundtrip (no trailing =)', BloggerImageUrl::parse($LH3_BARE)->toString(), 'https://lh3.googleusercontent.com/Jvmz11cLrvNIHG_LWjVO9B-UV2IN4Cfk1pycbhWZl6IriMgCAGCOFuBRtoHaiZ6xeVGqCugZcCql');

// Path style without any param segment: params inserted before filename.
$NO_PARAMS = 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEjHashHash/wpoa_1_full.jpeg';
check('no-params parse empty', BloggerImageUrl::parse($NO_PARAMS)->paramString(), '');
check('no-params insert s1600', BloggerImageUrl::parse($NO_PARAMS)->withSquareSize(1600)->toString(),
    'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEjHashHash/s1600/wpoa_1_full.jpeg');

// --- Square / dimensions ----------------------------------------------
check('full -> s1600', $p->withSquareSize(1600)->toString(), str_replace('/s320/', '/s1600/', $BLOGGER));
check('medium -> s480', $p->withSquareSize(480)->toString(), str_replace('/s320/', '/s480/', $BLOGGER));
check('thumbnail -> s150', $p->withSquareSize(150)->toString(), str_replace('/s320/', '/s150/', $BLOGGER));
// Immutability: original unchanged.
check('immutable original', $p->paramString(), 's320');

check('dimensions crop', $p->withDimensions(150, 150, true)->paramString(), 'w150-h150-c');
check('dimensions fit', $p->withDimensions(300, 300)->paramString(), 'w300-h300');
check('dimensions width only', $p->withDimensions(768, 0)->paramString(), 'w768');
check('dimensions noUpscale', $p->withDimensions(300, 300, false, true)->paramString(), 'w300-h300-nu');
check('lh3 dimensions replace (keeps n-o)', $p3->withDimensions(200, 100, true)->paramString(), 'n-o-w200-h100-c');

// --- Other params -------------------------------------------------------
check('format webp', $p->withOutputFormat('webp')->paramString(), 's320-rw');
check('format replace', $p->withOutputFormat('webp')->withOutputFormat('jpeg')->paramString(), 's320-rj');
check('quality clamp', $p->withQuality(150)->paramString(), 's320-l100');
check('crop mode ci', $p->withCrop('ci')->paramString(), 's320-ci');
check('rotate', $p->withRotate(90)->paramString(), 's320-r90');
check('flip', $p->withFlipHorizontal()->withFlipVertical()->paramString(), 's320-fh-fv');
check('force scale drops s#', $p->withDimensions(200, 100)->withForceScale(true)->paramString(), 'w200-h100-s');
check('unknown token preserved', BloggerImageUrl::parse($LH3)->withSquareSize(512)->paramString(), 'n-o-s512');

// --- Builder ------------------------------------------------------------
check('builder square', BloggerImageUrlBuilder::fromUrl($BLOGGER)->square(1600)->build(), str_replace('/s320/', '/s1600/', $BLOGGER));
check('builder chain', BloggerImageUrlBuilder::fromUrl($BLOGGER)->dimensions(480, 0)->outputFormat('webp')->quality(85)->build(),
    str_replace('/s320/', '/w480-rw-l85/', $BLOGGER));
try {
    BloggerImageUrlBuilder::fromUrl('https://example.com/x.jpg');
    check('builder throws on non-blogger', 'no-throw', 'throw');
} catch (InvalidArgumentException $e) {
    check('builder throws on non-blogger', 'throw', 'throw');
}

// --- ImageParams helpers -------------------------------------------------
check('isParamString s320', ImageParams::isParamString('s320'), true);
check('isParamString w176-h176-n-o', ImageParams::isParamString('w176-h176-n-o'), true);
check('isParamString hash', ImageParams::isParamString('AVvXsEjn1J_jHDLlr9S8MEG'), false);
check('isParamString filename', ImageParams::isParamString('wpoa_26461_full.jpeg'), false);
check('tokenName fcrop64', ImageParams::tokenName('fcrop64=1,00008000ffffffff'), 'fcrop64');
check('parse fSoften', ImageParams::parse('fSoften=600,50,80'), ['fSoften=600,50,80']);

// --- Query string preservation ------------------------------------------
$q = $BLOGGER . '?title=x';
check('query preserved', BloggerImageUrl::parse($q)->withSquareSize(150)->toString(), str_replace('/s320/', '/s150/', $q));

echo $failures === 0 ? "OK ({$count} assertions)\n" : "FAILED ({$failures}/{$count})\n";
exit($failures === 0 ? 0 : 1);
