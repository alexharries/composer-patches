<?php

/**
 * @file
 * Test the Locker class.
 */

namespace cweagans\Composer\Tests\Unit;

use Codeception\Test\Unit;
use Composer\IO\NullIO;
use Composer\Json\JsonFile;
use cweagans\Composer\Locker;
use cweagans\Composer\Patch;
use cweagans\Composer\PatchCollection;

class LockerTest extends Unit
{
    protected string $lockPath;

    protected function setUp(): void
    {
        $this->lockPath = tempnam(sys_get_temp_dir(), 'patches-lock-test');
        unlink($this->lockPath);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->lockPath)) {
            unlink($this->lockPath);
        }
    }

    protected function createLocker(): Locker
    {
        return new Locker(new JsonFile($this->lockPath, null, new NullIO()));
    }

    protected function createPatch(string $package, string $description, string $url): Patch
    {
        $patch = new Patch();
        $patch->package = $package;
        $patch->description = $description;
        $patch->url = $url;
        $patch->sha256 = hash('sha256', $url);
        $patch->depth = 1;

        return $patch;
    }

    protected function createCollection(array $definitions): PatchCollection
    {
        $collection = new PatchCollection();
        foreach ($definitions as $definition) {
            [$package, $description, $url] = $definition;
            $patch = $this->createPatch($package, $description, $url);
            $patch->extra['provenance'] = $definition[3] ?? 'root';
            $collection->addPatch($patch);
        }

        return $collection;
    }

    /**
     * Test that a lock written from a collection matches that collection, regardless of sha256 and depth.
     */
    public function testMatchesDefinitionsWhenUnchanged()
    {
        $locker = $this->createLocker();
        $locked = $this->createCollection([
            ['drupal/foo', 'First', 'patches/first.patch'],
            ['drupal/bar', 'Second', 'patches/second.patch'],
        ]);
        $locker->setLockData($locked);

        // Resolved patches have not been downloaded, so they have no sha256 or depth.
        $resolved = new PatchCollection();
        foreach (
            [
            ['drupal/bar', 'Second', 'patches/second.patch'],
            ['drupal/foo', 'First', 'patches/first.patch'],
            ] as [$package, $description, $url]
        ) {
            $patch = new Patch();
            $patch->package = $package;
            $patch->description = $description;
            $patch->url = $url;
            $patch->extra['provenance'] = 'root';
            $resolved->addPatch($patch);
        }

        $this->assertTrue($this->createLocker()->matchesDefinitions($resolved));
    }

    /**
     * Test that the lock is stale when a patch has been added, removed or changed.
     *
     * @dataProvider staleDefinitionsDataProvider
     */
    public function testMatchesDefinitionsWhenStale(array $resolvedDefinitions)
    {
        $locker = $this->createLocker();
        $locker->setLockData($this->createCollection([
            ['drupal/foo', 'First', 'patches/first.patch'],
        ]));

        $this->assertFalse(
            $this->createLocker()->matchesDefinitions($this->createCollection($resolvedDefinitions))
        );
    }

    public static function staleDefinitionsDataProvider(): array
    {
        return [
            'patch added' => [[
                ['drupal/foo', 'First', 'patches/first.patch'],
                ['drupal/foo', 'Second', 'patches/second.patch'],
            ]],
            'patch added for another package' => [[
                ['drupal/foo', 'First', 'patches/first.patch'],
                ['drupal/bar', 'Second', 'patches/second.patch'],
            ]],
            'patch removed' => [[]],
            'description changed' => [[
                ['drupal/foo', 'Renamed', 'patches/first.patch'],
            ]],
            'provenance changed' => [[
                ['drupal/foo', 'First', 'patches/first.patch', 'dependency:some/profile'],
            ]],
            'url changed' => [[
                ['drupal/foo', 'First', 'patches/other.patch'],
            ]],
        ];
    }

    /**
     * Test that a missing lock file never matches.
     */
    public function testMatchesDefinitionsWithoutLockFile()
    {
        $this->assertFalse(
            $this->createLocker()->matchesDefinitions($this->createCollection([
                ['drupal/foo', 'First', 'patches/first.patch'],
            ]))
        );
    }
}
