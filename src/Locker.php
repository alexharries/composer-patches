<?php

namespace cweagans\Composer;

// Much of this file was taken directly from Composer's locker.

use Composer\Json\JsonFile;
use LogicException;
use Seld\JsonLint\ParsingException;

class Locker
{
    protected JsonFile $lockFile;

    protected bool $virtualFileWritten = false;

    protected ?array $lockDataCache = null;

    protected string $hash;

    public function __construct(JsonFile $lockFile)
    {
        $this->lockFile = $lockFile;
    }

    /**
     * Returns the sha256 hash of the sorted content of the patches.lock.json file.
     *
     * @param PatchCollection $patchCollection
     *   The resolved patches for the project.
     */
    public static function getCollectionHash(PatchCollection $patchCollection): string
    {
        $file = $patchCollection->jsonSerialize();
        ksort($file);
        return hash('sha256', JsonFile::encode($file, 0));
    }

    public function isLocked(): bool
    {
        if (!$this->virtualFileWritten && !$this->lockFile->exists()) {
            return false;
        }

        try {
            $data = $this->getLockData();
            return isset($data['patches']);
        } catch (LogicException $e) {
            return false;
        }
    }

    public function isFresh(PatchCollection $patchCollection): bool
    {
        try {
            $lock = $this->getLockData();
        } catch (LogicException $e) {
            return false;
        }

        if (empty($lock['patches']) || empty($lock['_hash'])) {
            return false;
        }

        $expectedHash = self::getCollectionHash($patchCollection);

        return $expectedHash === $lock['_hash'];
    }

    /**
     * Whether the patch definitions in the lock match the given patches.
     *
     * Only the package, description, URL and provenance of each patch are compared (a patch that moves from the root
     * package to a dependency has to be noticed, as local patch files are looked for in different places). The sha256
     * and depth values are populated by
     * downloading the patch, which is not possible before dependencies are installed, so they cannot be part of the
     * comparison (and are the reason that isFresh() cannot be used here).
     *
     * @param PatchCollection $patchCollection
     *   The patches currently defined in the project and its dependencies.
     */
    public function matchesDefinitions(PatchCollection $patchCollection): bool
    {
        try {
            $lock = $this->getLockData();
        } catch (LogicException $e) {
            return false;
        }

        if (!isset($lock['patches'])) {
            return false;
        }

        return self::getDefinitions(PatchCollection::fromJson($lock)) === self::getDefinitions($patchCollection);
    }

    /**
     * Returns a sorted list of the definitions (package, description, URL and provenance) of every patch in a
     * collection.
     */
    protected static function getDefinitions(PatchCollection $patchCollection): array
    {
        $definitions = [];
        foreach ($patchCollection->getPatchedPackages() as $package) {
            foreach ($patchCollection->getPatchesForPackage($package) as $patch) {
                $definitions[] = implode(
                    "\n",
                    [$package, $patch->description, $patch->url, $patch->extra['provenance'] ?? '']
                );
            }
        }
        sort($definitions);

        return $definitions;
    }

    public function getLockData(): array
    {
        if (!is_null($this->lockDataCache)) {
            return $this->lockDataCache;
        }

        if (!$this->lockFile->exists()) {
            throw new LogicException('No lockfile found. Unable to read locked patches.');
        }

        return $this->lockDataCache = $this->lockFile->read();
    }

    public function setLockData(PatchCollection $patchCollection, bool $write = true): bool
    {
        $lock = $patchCollection->jsonSerialize();
        $lock['_hash'] = self::getCollectionHash($patchCollection);
        ksort($lock);

        try {
            $isLocked = $this->isLocked();
        } catch (ParsingException $e) {
            $isLocked = false;
        }
        // The patches in $lock are objects until they are encoded, so compare the encoded data with the stored data.
        if (!$isLocked || JsonFile::parseJson(JsonFile::encode($lock)) !== $this->getLockData()) {
            if ($write) {
                $this->lockFile->write($lock);
                $this->lockDataCache = null;
                $this->virtualFileWritten = false;
            } else {
                $this->virtualFileWritten = true;
                $this->lockDataCache = JsonFile::parseJson(JsonFile::encode($lock));
            }

            return true;
        }

        return false;
    }
}
