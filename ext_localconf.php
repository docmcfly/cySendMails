<?php
use Cylancer\CySendMails\Controller\MessageFormController;
use TYPO3\CMS\Core\Log\LogLevel;
use TYPO3\CMS\Core\Log\Writer\DatabaseWriter;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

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

defined('TYPO3') || die('Access denied.');

ExtensionUtility::configurePlugin(
    'CySendMails',
    'MessageForm',
    [
        MessageFormController::class => 'show, send'
    ],
    // non-cacheable actions
    [
        MessageFormController::class => 'show, send'
    ],
    ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT
);

// Numeric keys: the TemplatedEmailFactory fails with string keys if a site sets own e-mail paths
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1796327421] = 'EXT:cy_send_mails/Resources/Private/Templates/MessageMail/';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['layoutRootPaths'][1796327421] = 'EXT:cy_send_mails/Resources/Private/Layouts/MessageMail/';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['partialRootPaths'][1796327421] = 'EXT:cy_send_mails/Resources/Private/Partials/MessageMail/';

// Log warnings and errors of this extension into the database (table sys_log, visible in the backend module "System > Log").
$GLOBALS['TYPO3_CONF_VARS']['LOG']['Cylancer']['CySendMails']['writerConfiguration'] = [
    LogLevel::WARNING => [
        DatabaseWriter::class => [],
    ],
];
