<?php

/**
 * @var \Codeception\Scenario $scenario
 */

use cweagans\Composer\Tests\AcceptanceTester;

$I = new AcceptanceTester($scenario);

$I->wantTo('apply a local patch file that is shipped by a dependency, with or without a lock file');
$I->amInPath(codecept_data_dir('fixtures/local-patches-in-dependencies'));

// No lock file: the patch file lives in a package that may not be installed when the package it patches is.
$I->runComposerCommand('install', ['-vvv']);
$I->seeFileFound('Added.php', 'vendor/cweagans/local-target/src');
$I->openFile('patches.lock.json');
$I->seeInThisFile('patches/add-class.patch');
$I->seeInThisFile('dependency:cweagans/local-dependency');

// A clean install from the lock file applies the patch, and leaves the lock file alone.
$I->runShellCommand('rm -r vendor');
$I->runComposerCommand('install', ['-vvv']);
$I->seeFileFound('Added.php', 'vendor/cweagans/local-target/src');
$I->cantSeeInComposerOutput('Updated patches.lock.json');

// A lock file that is missing is created again.
$I->runShellCommand('rm -r vendor');
$I->runShellCommand('rm patches.lock.json');
$I->runComposerCommand('install', ['-vvv']);
$I->seeFileFound('Added.php', 'vendor/cweagans/local-target/src');
$I->seeFileFound('patches.lock.json');
