<?php

/**
 * @var \Codeception\Scenario $scenario
 */

use cweagans\Composer\Tests\AcceptanceTester;

$I = new AcceptanceTester($scenario);

$I->wantTo('see a package whose patch failed reinstalled and patched again, instead of being left unpatched');
$I->amInPath(codecept_data_dir('fixtures/failed-patch-is-rolled-back'));
$I->runShellCommand('rm -rf vendor patches.lock.json composer.lock patches/current.patch');

// A patch that does not apply fails the install.
$I->runShellCommand('cp patches/does-not-apply.patch patches/current.patch');
$I->runComposerCommand('install', ['-vvv'], false);
$I->seeInComposerOutput('No available patcher was able to apply patch');
$I->seeComposerStatusCodeIsNot(0);

// Rerunning install must fail again. It used to report "Nothing to install" and exit 0, leaving the
// package unpatched.
$I->runComposerCommand('install', ['-vvv'], false);
$I->seeInComposerOutput('No available patcher was able to apply patch');
$I->seeComposerStatusCodeIsNot(0);

// patches-repatch must report the failure too (it used to exit 0 whatever happened).
$I->runShellCommand('composer patches-repatch 2>&1', false);
$I->seeResultCodeIsNot(0);
$I->seeInShellOutput('No available patcher was able to apply patch');

// Once the patch is fixed, a plain install reinstalls the package and applies it.
$I->runShellCommand('cp patches/applies.patch patches/current.patch');
$I->runComposerCommand('install', ['-vvv']);
$I->seeFileFound('Added.php', 'vendor/cweagans/local-target/src');
