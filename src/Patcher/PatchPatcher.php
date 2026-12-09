<?php

namespace cweagans\Composer\Patcher;

use cweagans\Composer\Patch;

/**
 * Applies patches with GNU patch.
 *
 * The Git patchers are strict: they reject a patch if its context does not match exactly. GNU patch tolerates a small
 * amount of fuzz in the context, which is what Composer Patches 1.x relied on, and many patches (especially ones that
 * have been applied to a newer release than they were written for) only apply this way. This patcher runs after the
 * Git patchers, so it is only used for patches that they cannot apply.
 */
class PatchPatcher extends PatcherBase
{
    protected string $tool = 'patch';

    public function apply(Patch $patch, string $path): bool
    {
        // Dry run first, so that a patch that does not apply leaves the package untouched.
        $status = $this->executeCommand(
            '%s -p%s -d %s --batch --no-backup-if-mismatch --dry-run -i %s',
            $this->patchTool(),
            $patch->depth,
            $path,
            $patch->localPath
        );
        if (!$status) {
            return false;
        }

        return $this->executeCommand(
            '%s -p%s -d %s --batch --no-backup-if-mismatch -i %s',
            $this->patchTool(),
            $patch->depth,
            $path,
            $patch->localPath
        );
    }

    public function canUse(): bool
    {
        $output = "";
        $result = $this->executor->execute($this->patchTool() . ' --version', $output);
        return ($result === 0);
    }
}
