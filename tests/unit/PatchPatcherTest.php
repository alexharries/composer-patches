<?php

/**
 * @file
 * Test the GNU patch patcher.
 */

namespace cweagans\Composer\Tests\Unit;

use Codeception\Test\Unit;
use Codeception\Util\Stub;
use Composer\Composer;
use Composer\IO\NullIO;
use Composer\Plugin\PluginInterface;
use cweagans\Composer\Patch;
use cweagans\Composer\Patcher\GitPatcher;
use cweagans\Composer\Patcher\PatchPatcher;

class PatchPatcherTest extends Unit
{
    protected string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/patch-patcher-test-' . uniqid();
        mkdir($this->dir . '/target', 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    protected function createPatcher(string $class)
    {
        return new $class(new Composer(), new NullIO(), Stub::makeEmpty(PluginInterface::class));
    }

    /**
     * Write a file, and a patch for it whose outermost context line no longer matches the file (so it needs fuzz).
     */
    protected function createFuzzyPatch(): Patch
    {
        file_put_contents($this->dir . '/target/file.txt', implode("\n", [
            'ONE', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', '',
        ]));
        $patchFile = $this->dir . '/fuzzy.patch';
        file_put_contents($patchFile, implode("\n", [
            '--- a/file.txt',
            '+++ b/file.txt',
            '@@ -1,7 +1,8 @@',
            ' one',
            ' two',
            ' three',
            ' four',
            '+added',
            ' five',
            ' six',
            ' seven',
            '',
        ]));

        $patch = new Patch();
        $patch->package = 'test/package';
        $patch->description = 'Needs fuzz';
        $patch->url = $patchFile;
        $patch->localPath = $patchFile;
        $patch->depth = 1;

        return $patch;
    }

    public function testCanUse()
    {
        $this->assertTrue($this->createPatcher(PatchPatcher::class)->canUse());
    }

    /**
     * Test that a patch needing fuzz is rejected by the strict Git patcher but applied by GNU patch.
     */
    public function testAppliesAPatchThatNeedsFuzz()
    {
        $patch = $this->createFuzzyPatch();
        $path = $this->dir . '/target';

        // The Git patcher only works in a git repository, so give it one.
        exec('git -C ' . escapeshellarg($path) . ' init -q');
        $this->assertFalse($this->createPatcher(GitPatcher::class)->apply($patch, $path));
        $this->assertStringNotContainsString('added', file_get_contents($path . '/file.txt'));

        $this->assertTrue($this->createPatcher(PatchPatcher::class)->apply($patch, $path));
        $this->assertStringContainsString('added', file_get_contents($path . '/file.txt'));
        $this->assertFileDoesNotExist($path . '/file.txt.orig');
    }

    /**
     * Test that a patch that does not apply at all leaves the file untouched.
     */
    public function testLeavesFileAloneWhenPatchDoesNotApply()
    {
        $patch = $this->createFuzzyPatch();
        $path = $this->dir . '/target';
        file_put_contents($path . '/file.txt', "completely\ndifferent\ncontent\n");

        $this->assertFalse($this->createPatcher(PatchPatcher::class)->apply($patch, $path));
        $this->assertSame("completely\ndifferent\ncontent\n", file_get_contents($path . '/file.txt'));
    }
}
