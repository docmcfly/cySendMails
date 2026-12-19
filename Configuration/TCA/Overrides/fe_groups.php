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

defined('TYPO3') || die('Access denied.');

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;


$translationPath = 'LLL:EXT:cy_send_mails/Resources/Private/Language/locallang_db.xlf:fe_groups';

ExtensionManagementUtility::addTCAcolumns(
    'fe_groups',
    [
        'receiver_group' => [
            'label' => "$translationPath.receiverGroups",
            'config' => [
                'type' => 'select',
                'renderType' => 'selectMultipleSideBySide',
                'foreign_table' => 'fe_groups',
                'foreign_table_where' => " AND {#fe_groups}.{#receiver_group_name} <> '' ",
                'MM' => 'tx_cysendmails_fegroups_receivergroup_mm',
            ],

        ],
        'receiver_group_name' => [
            'label' => "$translationPath.receiverGroupName",
            'config' => [
                'type' => 'input',
                'eval' => 'trim, unique',
                'size' => 40,
            ],

        ]
    ]
);

ExtensionManagementUtility::addToAllTCAtypes(
    'fe_groups',
    "--div--;$translationPath.tabSettings, receiver_group, receiver_group_name"
);
