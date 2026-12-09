<?php

namespace cweagans\Composer\Downloader\Exception;

use Exception;

/**
 * Thrown when a local patch file declared by a dependency cannot be found (yet).
 *
 * This is expected while a dependency has not been installed yet, so callers may defer the patch rather than fail.
 */
class PatchSourceMissingException extends Exception
{
    public function __construct(string $url, string $declaredBy)
    {
        parent::__construct(
            "The local patch file $url declared by $declaredBy could not be found in $declaredBy or in the project " .
            "root.",
            0,
            null
        );
    }
}
