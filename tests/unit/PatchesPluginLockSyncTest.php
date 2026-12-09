<?php

/**
 * @file
 * Test the lock file synchronisation helpers of the Patches plugin class.
 */

namespace cweagans\Composer\Tests\Unit;

use Codeception\Test\Unit;
use cweagans\Composer\Patch;
use cweagans\Composer\PatchCollection;
use cweagans\Composer\Plugin\Patches;

class PatchesPluginLockSyncTest extends Unit
{
    protected Patches $plugin;

    protected function setUp(): void
    {
        // Expose the protected helpers for testing.
        $this->plugin = new class extends Patches {
            public function isLocalPathPublic(string $url): bool
            {
                return $this->isLocalPath($url);
            }

            public function getChangedPackagesPublic(PatchCollection $locked, PatchCollection $resolved): array
            {
                return $this->getChangedPackages($locked, $resolved);
            }
        };
    }

    /**
     * @dataProvider localPathDataProvider
     */
    public function testIsLocalPath(string $url, bool $expected)
    {
        $this->assertSame($expected, $this->plugin->isLocalPathPublic($url));
    }

    public static function localPathDataProvider(): array
    {
        return [
            'relative path' => ['patches/fix.patch', true],
            'path with leading dot' => ['./patches/fix.patch', true],
            'absolute path' => ['/var/www/patches/fix.patch', true],
            'https URL' => ['https://example.com/fix.patch', false],
            'http URL' => ['http://example.com/fix.patch', false],
            'file URL' => ['file:///var/www/fix.patch', false],
        ];
    }

    protected function createCollection(array $definitions): PatchCollection
    {
        $collection = new PatchCollection();
        foreach ($definitions as [$package, $description, $url]) {
            $patch = new Patch();
            $patch->package = $package;
            $patch->description = $description;
            $patch->url = $url;
            $collection->addPatch($patch);
        }

        return $collection;
    }

    public function testGetChangedPackages()
    {
        $locked = $this->createCollection([
            ['drupal/unchanged', 'Same', 'patches/same.patch'],
            ['drupal/added-to', 'First', 'patches/first.patch'],
            ['drupal/removed', 'Gone', 'patches/gone.patch'],
            ['drupal/edited', 'Old description', 'patches/edited.patch'],
        ]);
        $resolved = $this->createCollection([
            ['drupal/unchanged', 'Same', 'patches/same.patch'],
            ['drupal/added-to', 'First', 'patches/first.patch'],
            ['drupal/added-to', 'Second', 'patches/second.patch'],
            ['drupal/edited', 'New description', 'patches/edited.patch'],
            ['drupal/new', 'Brand new', 'patches/new.patch'],
        ]);

        $changed = $this->plugin->getChangedPackagesPublic($locked, $resolved);
        sort($changed);

        $this->assertSame(['drupal/added-to', 'drupal/edited', 'drupal/new', 'drupal/removed'], $changed);
    }

    public function testGetChangedPackagesWhenNothingChanged()
    {
        $definitions = [['drupal/foo', 'First', 'patches/first.patch']];

        $this->assertSame(
            [],
            $this->plugin->getChangedPackagesPublic(
                $this->createCollection($definitions),
                $this->createCollection($definitions)
            )
        );
    }
}
