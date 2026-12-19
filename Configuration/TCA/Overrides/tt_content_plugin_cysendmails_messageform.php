<?php

/**
 *
 * This file is part of the "cy_send_mails" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 */

use TYPO3\CMS\Core\Schema\Struct\SelectItem;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

$extension = 'cySendMails';
$plugin = 'messageForm';

$signatur = strtolower($extension . '_' . $plugin);
$iconIdentifier = $extension . '-' . $plugin;

$translationPath = 'LLL:EXT:cy_send_mails/Resources/Private/Language/locallang_be_' . $plugin . '.xlf:';

ExtensionManagementUtility::addPlugin(
    new SelectItem(
        'select',
        $translationPath . 'plugin.name',
        $signatur,
        $iconIdentifier,
        'cySendMails',
        $translationPath . 'plugin.description',
    ),
);

// The FlexForm gets its own tab "Settings" (instead of the tab "Plugin" of the core).
$GLOBALS['TCA']['tt_content']['types'][$signatur]['columnsOverrides']['pi_flexform']['config']['ds'] =
    'FILE:EXT:cy_send_mails/Configuration/Flexforms/' . $plugin . '.xml';

ExtensionManagementUtility::addToAllTCAtypes(
    'tt_content',
    '--div--;' . $translationPath . 'flexforms_general.title,pi_flexform',
    $signatur,
    'after:palette:headers'
);
