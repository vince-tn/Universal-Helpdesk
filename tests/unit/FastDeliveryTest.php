<?php

use App\Controllers\AssetController;
use App\Filters\Compress;
use CodeIgniter\Test\CIUnitTestCase;

final class FastDeliveryTest extends CIUnitTestCase
{
    public function testGzipIsAcceptedOnlyWhenOffered(): void
    {
        $this->assertTrue(Compress::acceptsGzip('gzip, deflate, br, zstd'));
        $this->assertTrue(Compress::acceptsGzip('br;q=1.0, gzip;q=0.8'));
        $this->assertFalse(Compress::acceptsGzip('gzip;q=0'));
        $this->assertFalse(Compress::acceptsGzip('br, deflate'));
        $this->assertFalse(Compress::acceptsGzip(''));
    }

    public function testOnlyLargeTextResponsesAreCompressed(): void
    {
        $page = str_repeat('<p>ticket</p>', 200);

        $this->assertTrue(Compress::shouldCompress($page, 'gzip', 'text/html; charset=UTF-8', ''));
        $this->assertTrue(Compress::shouldCompress($page, 'gzip', 'application/json', ''));
        $this->assertFalse(Compress::shouldCompress('<p>tiny</p>', 'gzip', 'text/html', ''));
        $this->assertFalse(Compress::shouldCompress($page, 'gzip', 'image/png', ''));
        $this->assertFalse(Compress::shouldCompress($page, 'gzip', 'text/html', 'gzip'));
        $this->assertFalse(Compress::shouldCompress($page, '', 'text/html', ''));
        $this->assertFalse(Compress::shouldCompress(null, 'gzip', 'text/html', ''));
    }

    public function testAssetsResolveOnlyInsidePublicStaticFolders(): void
    {
        $this->assertNotNull(AssetController::resolve('css/style.css'));
        $this->assertNotNull(AssetController::resolve('favicon-covau.svg'));
        $this->assertNull(AssetController::resolve('index.php'));
        $this->assertNull(AssetController::resolve('../app/Config/App.php'));
        $this->assertNull(AssetController::resolve('css/../index.php'));
        $this->assertNull(AssetController::resolve('css/missing.css'));
        $this->assertNull(AssetController::resolve('uploads/tickets/x.png'));
    }

    public function testAssetHelperPointsAtTheCachedRoute(): void
    {
        $this->assertMatchesRegularExpression('#^/static/css/style\.css\?v=\d+$#', asset('css/style.css'));
        $this->assertSame('/nothing-here.css', asset('nothing-here.css'));
    }
}
