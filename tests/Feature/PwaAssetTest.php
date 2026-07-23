<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PwaAssetTest extends TestCase
{
    public function test_manifest_contains_required_pwa_configuration(): void
    {
        $manifestPath = public_path('manifest.webmanifest');

        $this->assertFileExists($manifestPath);

        $manifest = json_decode(File::get($manifestPath), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('HAQU - Halaqah Al-Qur\'an Masjid Ummuh', $manifest['name']);
        $this->assertSame('HAQU', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/?source=pwa', $manifest['start_url']);
        $this->assertSame('#047857', $manifest['theme_color']);
        $this->assertSame('#ecfdf5', $manifest['background_color']);
        $this->assertSame('portrait-primary', $manifest['orientation']);
        $this->assertNotEmpty($manifest['icons']);
    }

    public function test_pwa_icons_service_worker_and_offline_page_exist(): void
    {
        collect([
            'pwa/icon-192x192.png',
            'pwa/icon-512x512.png',
            'pwa/maskable-icon-512x512.png',
            'pwa/apple-touch-icon.png',
            'pwa/favicon-32x32.png',
            'pwa/icon.svg',
            'images/haqu-hero-halaqah.webp',
            'sw.js',
            'offline.html',
        ])->each(fn (string $path) => $this->assertFileExists(public_path($path)));

        $serviceWorker = File::get(public_path('sw.js'));
        $offlinePage = File::get(public_path('offline.html'));

        $this->assertStringContainsString('cacheFirst', $serviceWorker);
        $this->assertStringContainsString('networkFirst', $serviceWorker);
        $this->assertStringContainsString('networkWithoutCache', $serviceWorker);
        $this->assertStringContainsString('PUBLIC_NAVIGATION_PATHS', $serviceWorker);
        $this->assertStringContainsString('staleWhileRevalidate', $serviceWorker);
        $this->assertStringContainsString('/offline.html', $serviceWorker);
        $this->assertStringContainsString("key.startsWith('haqu-')", $serviceWorker);
        $this->assertStringContainsString('Coba Lagi', $offlinePage);
    }
}
