<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Recaptcha;

class RecaptchaGuard
{
    public const string RECAPTCHA_KEY = 'smart_cart';

    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface $isCaptchaEnabled,
        protected \Magento\ReCaptchaUi\Model\CaptchaResponseResolverInterface $captchaResponseResolver,
        protected \Magento\ReCaptchaUi\Model\ValidationConfigResolverInterface $validationConfigResolver,
        protected \Magento\ReCaptchaValidationApi\Api\ValidatorInterface $captchaValidator
    ) {
    }

    public function isValid(): bool
    {
        if (!$this->isCaptchaEnabled->isCaptchaEnabledFor(self::RECAPTCHA_KEY)) {
            return true;
        }

        try {
            $reCaptchaResponse = $this->captchaResponseResolver->resolve($this->request);
        } catch (\Magento\Framework\Exception\InputException $exception) {
            return false;
        }

        $validationConfig = $this->validationConfigResolver->get(self::RECAPTCHA_KEY);

        return $this->captchaValidator->isValid($reCaptchaResponse, $validationConfig)->isValid();
    }
}
