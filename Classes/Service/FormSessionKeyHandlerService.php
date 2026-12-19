<?php

declare(strict_types=1);

namespace Cylancer\CySendMails\Service;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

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
class FormSessionKeyHandlerService implements SingletonInterface
{

    /**
     * Maximum number of form keys kept per frontend user session.
     * If the limit is exceeded, the oldest keys are dropped.
     */
    private const MAX_FORM_KEYS = 10;

    /**
     * Creates a form key and stores the key in the frontend user session.
     * You can add this key in your form object.
     *
     * @param ServerRequestInterface $request
     * @param string $extensionKey
     * @return string
     */
    public function createSessionFormKey(ServerRequestInterface $request, string $extensionKey): string
    {
        $formKey = bin2hex(random_bytes(16));
        $frontendUser = $this->getFrontendUser($request);
        $formKeys = $this->getFormKeys($frontendUser, $extensionKey);
        $formKeys[$formKey] = $formKey;
        // PHP arrays keep the insertion order: the oldest keys are at the beginning.
        $formKeys = array_slice($formKeys, -self::MAX_FORM_KEYS, null, true);
        $frontendUser->setAndSaveSessionData($extensionKey, $formKeys);
        return $formKey;
    }

    /**
     * Returns true if the specified key exists in the frontend user session.
     *
     * @param ServerRequestInterface $request
     * @param string $extensionKey
     * @param string $formKey
     * @return bool
     */
    public function existsSessionFormKey(ServerRequestInterface $request, string $extensionKey, string $formKey): bool
    {
        $formKeys = $this->getFormKeys($this->getFrontendUser($request), $extensionKey);
        return key_exists($formKey, $formKeys);
    }

    /**
     * Removes the specified form key from the frontend user session.
     *
     * @param ServerRequestInterface $request
     * @param string $extensionKey
     * @param string $formKey
     * @return void
     */
    public function removeSessionFormKey(ServerRequestInterface $request, string $extensionKey, string $formKey): void
    {
        $frontendUser = $this->getFrontendUser($request);
        $formKeys = $this->getFormKeys($frontendUser, $extensionKey);
        if (!key_exists($formKey, $formKeys)) {
            throw new \Exception('User session data does not contain the form key: ' . $formKey);
        }
        unset($formKeys[$formKey]);
        $frontendUser->setAndSaveSessionData($extensionKey, $formKeys);
    }

    private function getFrontendUser(ServerRequestInterface $request): FrontendUserAuthentication
    {
        $frontendUser = $request->getAttribute('frontend.user');
        if (!$frontendUser instanceof FrontendUserAuthentication) {
            throw new \Exception('User has not a frontend user session.');
        }
        return $frontendUser;
    }

    /**
     * @return array<string, string>
     */
    private function getFormKeys(FrontendUserAuthentication $frontendUser, string $extensionKey): array
    {
        $formKeys = $frontendUser->getSessionData($extensionKey);
        return is_array($formKeys) ? $formKeys : [];
    }
}
