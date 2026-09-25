<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Controller\Ajax;

class Extract implements
    \Magento\Framework\App\Action\HttpPostActionInterface,
    \Magento\Framework\App\CsrfAwareActionInterface
{
    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Controller\ResultFactory $resultFactory,
        protected \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator,
        protected \Magento\Customer\Model\Session $customerSession,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Model\Ajax\ExtractRequestHandler $extractRequestHandler
    ) {
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $result = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_JSON);

        if (!$this->configuration->isFrontendEnabled()) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        if (!$this->configuration->isAllowedForCustomerGroup((int) $this->customerSession->getCustomerGroupId())) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        if ($this->configuration->isCustomerLoginRequired() && !$this->customerSession->isLoggedIn()) {
            return $result->setData(['success' => false, 'message' => (string) __('Please log in to use Smart Cart.')]);
        }

        return $this->extractRequestHandler->handle($this->request, $this, $result);
    }

    public function createCsrfValidationException(
        \Magento\Framework\App\RequestInterface $request
    ): ?\Magento\Framework\App\Request\InvalidRequestException {
        return null;
    }

    public function validateForCsrf(\Magento\Framework\App\RequestInterface $request): ?bool
    {
        return $this->formKeyValidator->validate($request);
    }
}
