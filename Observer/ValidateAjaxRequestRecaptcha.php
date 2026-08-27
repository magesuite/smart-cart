<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Observer;

class ValidateAjaxRequestRecaptcha implements \Magento\Framework\Event\ObserverInterface
{
    public const string RECAPTCHA_KEY = 'smart_cart';

    public function __construct(
        protected \Magento\Framework\UrlInterface $url,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\App\Response\Http $response,
        protected \Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface $isCaptchaEnabled,
        protected \Magento\ReCaptchaUi\Model\RequestHandlerInterface $requestHandler
    ) {
    }

    public function execute(\Magento\Framework\Event\Observer $observer): void
    {
        if (!$this->isCaptchaEnabled->isCaptchaEnabledFor(self::RECAPTCHA_KEY)) {
            return;
        }

        $redirectOnFailureUrl = $this->url->getUrl('smartcart');

        $this->requestHandler->execute(self::RECAPTCHA_KEY, $this->request, $this->response, $redirectOnFailureUrl);
    }
}
