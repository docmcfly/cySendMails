<?php
declare(strict_types=1);
namespace Cylancer\CySendMails\Controller;

use Cylancer\CySendMails\Domain\Repository\FrontendUserRepository;
use Cylancer\CySendMails\Domain\Repository\MessageRepository;
use Cylancer\CySendMails\Domain\Model\ValidationResults;
use Cylancer\CySendMails\Domain\Model\Message;
use Cylancer\CySendMails\Domain\Model\FrontendUserGroup;
use Cylancer\CySendMails\Domain\Model\FrontendUser;
use Cylancer\CySendMails\Service\FormSessionKeyHandlerService;
use Cylancer\CySendMails\Service\FrontendUserService;
use Cylancer\CySendMails\Service\MessageHtmlSanitizerService;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Mail\FluidEmail;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Mail\TemplatedEmailFactory;
use TYPO3\CMS\Core\Utility\MailUtility;
use TYPO3\CMS\Extbase\Http\ForwardResponse;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\FileUploadConfiguration;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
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

class MessageFormController extends \TYPO3\CMS\Extbase\Mvc\Controller\ActionController
{

    private const EXTENSION_NAME = 'CySendMails';

    public const TX_EXTENSION_NAME = 'tx_cy_send_mails';

    private const MAIL_TEMPLATE = 'MessageMail';

    private const FRONTEND_USER_STORAGE_UIDS = 'frontendUserStorageUids';

    private const MESSAGES_STORAGE_UID = 'messagesStorageUid';

    private const GROUP_MARKER = '#';

    private const EXCLUDE_MARKER = '- ';

    private const VALIDATION_RESULTS_KEY = 'validationResults';

    private const MESSAGE_KEY = 'message';
    private array $allowedReceivers;

    private array $allowedReceiverGroups;

    public function __construct(
        private readonly FrontendUserRepository $frontendUserRepository,
        private readonly MessageRepository $messageRepository,
        private readonly FormSessionKeyHandlerService $formSessionKeyHandlerService,
        private readonly FrontendUserService $frontendUserService,
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
        private readonly MessageHtmlSanitizerService $htmlSanitizer,
        private readonly TemplatedEmailFactory $templatedEmailFactory,
    ) {
    }

    protected function initializeAction(): void
    {
        $this->frontendUserRepository->setStorageUids(GeneralUtility::intExplode(',', $this->settings[MessageFormController::FRONTEND_USER_STORAGE_UIDS]));
        $this->messageRepository->setStorageUids(GeneralUtility::intExplode(',', $this->settings[MessageFormController::MESSAGES_STORAGE_UID]));

        if ($this->frontendUserService->isLogged()) {
            /** @var FrontendUser $frontendUser  */
            $this->allowedReceivers = array_filter(
                $this->frontendUserRepository->findAll()->toArray(),
                //
                function ($frontendUser) {
                    return !empty($frontendUser->getEmail());
                }
            );


            $tmp = [];

            foreach ($this->frontendUserService->getAllGroups($this->frontendUserService->getCurrentUser()) as $frontendUserGroup) {
                foreach ($frontendUserGroup->getReceiverGroup() as $receiverGroup) {
                    if (!empty($receiverGroup->getReceiverGroupName())) {
                        $tmp[$receiverGroup->getUid()] = $receiverGroup;
                    }
                }
            }
            $this->allowedReceiverGroups = array_values($tmp);
        } else {
            $this->allowedReceivers = [];
            $this->allowedReceiverGroups = [];
        }
    }


    public function showAction(): ResponseInterface
    {

        if ($this->request->hasArgument(MessageFormController::MESSAGE_KEY)) {
            $msg = $this->request->getArgument(MessageFormController::MESSAGE_KEY);
        } else {
            $msg = new Message();
            $msg->setSender($this->frontendUserService->getCurrentUser());
            $msg->setKey($this->formSessionKeyHandlerService->createSessionFormKey($this->request, MessageFormController::TX_EXTENSION_NAME));
        }

        $validationResults = $this->request->hasArgument(MessageFormController::VALIDATION_RESULTS_KEY) ? $this->request->getArgument(MessageFormController::VALIDATION_RESULTS_KEY) : new ValidationResults();

        // The receivers are delivered as JSON (data attribute in the template) for the autocomplete of the form.
        $receivers = array_merge(
            array_map(fn(FrontendUser $frontendUser) => (string) $frontendUser->getName(), $this->allowedReceivers),
            array_map(fn(FrontendUserGroup $frontendUserGroup) => MessageFormController::GROUP_MARKER . $frontendUserGroup->getReceiverGroupName(), $this->allowedReceiverGroups)
        );
        sort($receivers);

        $excludedReceivers = array_map(fn(FrontendUser $frontendUser) => MessageFormController::EXCLUDE_MARKER . $frontendUser->getName(), $this->allowedReceivers);
        sort($excludedReceivers);

        $receivers = array_merge($receivers, $excludedReceivers);

        $this->view->assign('message', $msg);
        $this->view->assign('receivers', json_encode($receivers, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        $this->view->assign('editorFeatures', json_encode($this->getEditorFeatures(), JSON_THROW_ON_ERROR));
        $this->view->assign('validationResults', $validationResults);
        $this->view->assign('footer', $this->settings['formFooter']);
        $this->view->assign('header', $this->settings['formHeader']);


        return $this->htmlResponse();
    }

    /**
     * The features of the editor that are switched on in the plugin settings (FlexForm).
     * Plugins that were saved before these settings existed have all features switched on.
     *
     * @return array<string, bool>
     */
    private function getEditorFeatures(): array
    {
        $features = [];
        foreach (['strikethrough' => 'editorStrikethrough', 'table' => 'editorTable', 'blockquote' => 'editorBlockquote'] as $feature => $setting) {
            $features[$feature] = !isset($this->settings[$setting]) || $this->settings[$setting] === '' || (bool) $this->settings[$setting];
        }
        return $features;
    }

    private function getValidReceiverGroup(string $name): ?FrontendUserGroup
    {
        /** @var FrontendUserGroup $frontendUserGroup  */
        foreach ($this->allowedReceiverGroups as $frontendUserGroup) {
            if ($frontendUserGroup->getReceiverGroupName() === $name) {
                return $frontendUserGroup;
            }
        }
        return null;
    }

    private function getValidReceiver(string $name): ?FrontendUser
    {
        /** @var FrontendUser $frontendUser  */
        foreach ($this->allowedReceivers as $frontendUser) {
            if ($frontendUser->getName() === $name) {
                return $frontendUser;
            }
        }
        return null;
    }
    public function initializeSendAction(): void
    {

        $message = $this->arguments->getArgument('message');
        $fileHandlingServiceConfiguration = $message->getFileHandlingServiceConfiguration();
        $uploadConfiguration = (new FileUploadConfiguration('attachments'))
            ->setUploadFolder('1:/_temp_/attachments');
        //  $uploadConfiguration->setDuplicationBehavior(DuplicationBehavior::RENAME);
        $fileHandlingServiceConfiguration->addFileUploadConfiguration($uploadConfiguration);
        $message->getPropertyMappingConfiguration()->skipProperties('attachments');
    }

    public function sendAction(Message $message): ForwardResponse|ResponseInterface
    {

        /** @var FrontendUser $frontendUser  */
        /** @var FrontendUserGroup $frontendUserGroup  */

        // Only logged in frontend users can send messages (the form is not shown to others, but requests can be forged).
        if (!$this->frontendUserService->isLogged()) {
            $this->deleteAttachments($message);
            return (new ForwardResponse('show'))->withArguments([]);
        }

        // The HTML of the message comes from the browser: remove everything that is not allowed in a mail.
        $message->setMessage($this->htmlSanitizer->sanitize($message->getMessage(), $this->getEditorFeatures()));

        // Preparing :: idetifier the receivers:
        $receiversSource = explode(',', (string) $message->getReceivers());
        $receiverGroups = [];
        $receivers = [];
        $excludedReceivers = [];

        $wrongReceiverGroups = [];
        $wrongReceivers = [];

        // collect the receiver, the receiver groups and the excluded receivers

        /** @var array $tmp  */
        foreach ($receiversSource as $receiver) {
            $receiver = trim($receiver);
            if (substr($receiver, 0, 1) === MessageFormController::GROUP_MARKER) {
                $tmp = $this->getValidReceiverGroup(substr($receiver, 1));
                if ($tmp != null) {
                    $receiverGroups[] = $tmp;
                } else {
                    $wrongReceiverGroups[] = substr($receiver, 1);
                }
            } else if (substr($receiver, 0, 2) === MessageFormController::EXCLUDE_MARKER) {
                $tmp = $this->getValidReceiver(substr($receiver, 2));
                if ($tmp != null) {
                    $excludedReceivers[$tmp->getUid()] = $tmp;
                } else {
                    if (!empty(trim($receiver))) {
                        $wrongReceivers[] = $receiver;
                    }
                }
            } else if (substr($receiver, 0, 2) !== MessageFormController::EXCLUDE_MARKER) {
                $tmp = $this->getValidReceiver($receiver);
                if ($tmp != null) {
                    $receivers[$tmp->getUid()] = $tmp;
                } else {
                    if (!empty(trim($receiver))) {
                        $wrongReceivers[] = $receiver;
                    }
                }
            }
        }

        // add the members of the receiver groups and remove the excluded receivers
        foreach ($receiverGroups as $receiverGroup) {
            foreach ($this->frontendUserRepository->findAll() as $frontendUser) {
                if (
                    in_array(
                        $receiverGroup->getUid(),
                        array_map(function ($frontendUserGroup) {
                            return $frontendUserGroup->getUid();
                        }, $this->frontendUserService->getAllGroups($frontendUser))
                    )
                ) {
                    if (!key_exists($frontendUser->getUid(), $receivers) && !empty($frontendUser->getEmail())) {
                        $receivers[$frontendUser->getUid()] = $frontendUser;
                    }
                }
            }
        }
        // removes the excluded receivers
        /** @var int $uid */
        foreach (array_keys($excludedReceivers) as $uid) {
            unset($receivers[$uid]);
        }

        /** @var ValidationResults $validationResults */
        $validationResults = $this->validate($message, $wrongReceivers, $wrongReceiverGroups);
        if (count($receivers) === 0 && count($wrongReceivers) === 0 && count($wrongReceiverGroups) === 0 && trim((string) $message->getReceivers()) !== '') {
            $validationResults->addError('receivers.noRecipients');
        }
        if (!$validationResults->hasErrors()) {

            /** @var FrontendUser $currentFrontendUser  */
            $currentFrontendUser = $this->frontendUserService->getCurrentUser();
            $message->setSender($currentFrontendUser);

            /** @var FileReference  $attachment */
            $attachmentListing = [];
            if ($message->getAttachments() !== null && $message->getAttachments()->count() > 0) {
                foreach ($message->getAttachments() as $attachment) {
                    $file = $attachment->getOriginalResource()->getOriginalFile();
                    $attachmentListing[] = $file->getName() . " (" . $this->formatBytes($file->getSize()) . ")";
                }
            }
            /** @var   Message $storedMessage   */
            $storedMessage = null;
            switch ($this->settings['saveMessages']) {
                case 'none':
                    break;
                case 'minimal':
                    $minimalMessage = new Message();
                    $minimalMessage->setPid(GeneralUtility::intExplode(',', $this->settings[MessageFormController::MESSAGES_STORAGE_UID])[0]);
                    $minimalMessage->setSender($message->getSender());
                    $minimalMessage->setSubject(mb_substr((string) $message->getSubject(), 0, 15));
                    $minimalMessage->setAttachmentsMetaData('count:' . ($message->getAttachments()->count()));
                    $minimalMessage->setMessage('-');
                    $minimalMessage->setReceivers($message->getReceivers());
                    $storedMessage = $minimalMessage;
                    $this->messageRepository->add($minimalMessage);
                    break;
                case 'full':
                    $message->setPid(GeneralUtility::intExplode(',', $this->settings[MessageFormController::MESSAGES_STORAGE_UID])[0]);
                    $message->setAttachmentsMetaData(implode("\n", $attachmentListing));
                    $storedMessage = $message;

                    break;
            }

            $senderNameSuffix = isset($this->settings['senderNameSuffix']) ? $this->settings['senderNameSuffix'] : '';
            $senderName = $message->getSender()->getName();
            if ($senderNameSuffix != null && strlen(trim($senderNameSuffix)) > 0) {
                $senderName .= ' (' . $senderNameSuffix . ')';
            }

            $sender = new Address(MailUtility::getSystemFromAddress(), $senderName);

            if ($message->getCopyToSender()) {
                $receivers[$currentFrontendUser->getUid()] = $currentFrontendUser;
            }

            $receiverListing = implode(', ', array_map(function ($frontendUser) {
                return $frontendUser->getName();
            }, $receivers));
            $receiverGroupListing = implode(', ', array_map(function ($frontendUserGroup) {
                return $frontendUserGroup->getReceiverGroupName();
            }, $receiverGroups));

            $subject = html_entity_decode($this->settings['subjectPrefix']) . $message->getSubject();

            $replyTo = null;
            if ($message->getSendSenderAddress()) {
                if (!empty($currentFrontendUser->getEmail())) {
                    $replyTo = new Address($currentFrontendUser->getEmail(), $currentFrontendUser->getName());
                }
            } else {
                if (!empty($this->settings['noReplySenderEmail'])) {
                    $replyTo = new Address($this->settings['noReplySenderEmail'], LocalizationUtility::translate('message.sender.noReply', 'CySendMails'));
                }
            }

            $this->formSessionKeyHandlerService->removeSessionFormKey($this->request, MessageFormController::TX_EXTENSION_NAME, (string) $message->getKey());

            if (!isset($this->settings['simulation']) || $this->settings['simulation'] != 1) {

                $fluidEmail = $this->templatedEmailFactory->createFromRequest($this->request);
                $fluidEmail

                    ->from($sender)
                    ->subject($subject)
                    ->format(FluidEmail::FORMAT_BOTH) // send HTML and plaintext mail
                    ->setTemplate(MessageFormController::MAIL_TEMPLATE)
                    ->assign('message', $message->getMessage())
                    ->assign('messageText', $this->htmlSanitizer->toPlainText($message->getMessage()))
                    ->assign('footerText', $this->htmlSanitizer->toPlainText($this->settings['emailFooter'] ?? ''))
                    ->assign('receiverListing', $receiverListing)
                    ->assign('receiverGroupListing', $receiverGroupListing)
                    ->assign('footer', $this->settings['emailFooter'])
                ;
                if ($replyTo !== null) {
                    $fluidEmail->replyTo($replyTo);
                }
                if ($message->getAttachments()->count() > 0) {
                    /** @var FileReference  $attachment */
                    foreach ($message->getAttachments() as $attachment) {
                        $file = $attachment->getOriginalResource()->getOriginalFile();
                        $fluidEmail->attachFromPath($file->getForLocalProcessing(false), $file->getName());
                    }
                }


                foreach ($receivers as $receiver) {
                    $fluidEmail->addBcc(new Address($receiver->getEmail(), $receiver->getFirstName() . ' ' . $receiver->getLastName()));
                }

                try {
                    $this->mailer->send($fluidEmail);
                    $successful = true;
                } catch (\Throwable $e) {
                    $this->logger->error('The message could not be sent.', ['exception' => $e]);
                    $successful = false;
                }
            } else {
                $successful = true;
            }
            // The attachments are not needed anymore (in every save mode, also if the mail could not be sent).
            $this->deleteAttachments($message);
            if ($storedMessage != null) {
                $this->messageRepository->add($storedMessage);
            }
            $this->view->assign('message', $message);
            $this->view->assign('receivers', $receiverListing);
            $this->view->assign('receiverGroups', $receiverGroupListing);
            $this->view->assign('attachments', $attachmentListing);
            if ($successful) {
                $this->view->assign('footer', $this->settings['successfulSendFooter']);
                $this->view->assign('header', $this->settings['successfulSendHeader']);
            } else {
                $this->view->assign('footer', $this->settings['failedSendFooter']);
                $this->view->assign('header', $this->settings['failedSendHeader']);
            }
            return $this->htmlResponse();
        } else {
            // The form can not show uploaded files again: remove them, the user has to select them again.
            $this->deleteAttachments($message);
            return (new ForwardResponse('show'))->withArguments([
                MessageFormController::VALIDATION_RESULTS_KEY => $validationResults,
                MessageFormController::MESSAGE_KEY => $message
            ]);
        }
    }

    private function validate(Message $message, array $wrongReceivers = [], array $wrongReceiverGroups = []): ValidationResults
    {

        /** @var ValidationResults $validationResults */
        $validationResults = new ValidationResults();
        if (!$this->formSessionKeyHandlerService->existsSessionFormKey($this->request, MessageFormController::TX_EXTENSION_NAME, (string) $message->getKey())) {
            $validationResults->addError('receivers.messageKeyInvalid');
        }
        if (strlen(trim((string) $message->getReceivers())) == 0) {
            $validationResults->addError('receivers.isEmpty');
        }
        if (strlen(trim($message->getSubject())) == 0) {
            $validationResults->addError('subject.isEmpty');
        }
        if ($this->htmlSanitizer->isEmpty($message->getMessage())) {
            $validationResults->addError('message.isEmpty');
        }
        if (count($wrongReceiverGroups) > 0) {
            $validationResults->addError('receivers.wrongReceiverGroups', [
                implode(', ', $wrongReceiverGroups)
            ]);
        }

        if (count($wrongReceivers) > 0) {
            $validationResults->addError('receivers.wrongReceivers', [
                implode(', ', $wrongReceivers)
            ]);
        }

        $attachmentSize = 0;
        if ($message->getAttachments() !== null && $message->getAttachments()->count() > 0) {
            /** @var \TYPO3\CMS\Extbase\Domain\Model\FileReference $attachment */
            foreach ($message->getAttachments() as $attachment) {
                $attachmentSize += $attachment->getOriginalResource()->getOriginalFile()->getSize();
            }


            if ($attachmentSize > intval($this->settings['maxAttachmentsSize'])) {
                $validationResults->addError('attachments.tooLarge', [
                    $this->formatBytes(intval($this->settings['maxAttachmentsSize']))
                ]);
            }

        }
        return $validationResults;
    }

    /**
     * Deletes the uploaded attachment files (temporary upload folder) and removes them from the message.
     */
    private function deleteAttachments(Message $message): void
    {
        /** @var FileReference $attachment */
        foreach ($message->getAttachments()->toArray() as $attachment) {
            $message->getAttachments()->detach($attachment);
            try {
                $attachment->getOriginalResource()->getOriginalFile()->delete();
            } catch (\Throwable $e) {
                $this->logger->warning('The attachment could not be deleted.', ['exception' => $e]);
            }
        }
    }

    private function formatBytes($bytes, $precision = 2): string
    {
        $units = [
            'Byte',
            'KB',
            'MB',
            'GB',
            'TB'
        ];
        $i = 0;

        while ($bytes > 1024) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, $precision) . ' ' . $units[$i];
    }

}