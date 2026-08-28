<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\Helper;

class ConfigurationTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\Framework\App\Config\ScopeConfigInterface&\PHPUnit\Framework\MockObject\MockObject $scopeConfig;
    protected \MageSuite\SmartCart\Helper\Configuration $configuration;

    protected function setUp(): void
    {
        $this->scopeConfig = $this->createMock(\Magento\Framework\App\Config\ScopeConfigInterface::class);
        $this->configuration = new \MageSuite\SmartCart\Helper\Configuration($this->scopeConfig);
    }

    public function testFrontendIsEnabledWhenModuleEnabledAndNotAdminOnly(): void
    {
        $this->scopeConfig->method('isSetFlag')->willReturnMap([
            ['smartcart/general/enabled', 'store', null, true],
            ['smartcart/general/admin_only', 'store', null, false],
        ]);

        $this->assertTrue($this->configuration->isFrontendEnabled());
    }

    public function testFrontendIsDisabledWhenAdminOnlyModeIsEnabled(): void
    {
        $this->scopeConfig->method('isSetFlag')->willReturnMap([
            ['smartcart/general/enabled', 'store', null, true],
            ['smartcart/general/admin_only', 'store', null, true],
        ]);

        $this->assertFalse($this->configuration->isFrontendEnabled());
    }

    public function testFrontendIsDisabledWhenModuleItselfIsDisabled(): void
    {
        $this->scopeConfig->method('isSetFlag')->willReturnMap([
            ['smartcart/general/enabled', 'store', null, false],
            ['smartcart/general/admin_only', 'store', null, false],
        ]);

        $this->assertFalse($this->configuration->isFrontendEnabled());
    }

    public function testCustomerLoginRequiredReadsItsOwnConfigPath(): void
    {
        $this->scopeConfig->expects($this->once())
            ->method('isSetFlag')
            ->with('smartcart/general/require_customer_login', 'store', null)
            ->willReturn(true);

        $this->assertTrue($this->configuration->isCustomerLoginRequired());
    }

    public function testAdminOnlyModeReadsItsOwnConfigPath(): void
    {
        $this->scopeConfig->expects($this->once())
            ->method('isSetFlag')
            ->with('smartcart/general/admin_only', 'store', null)
            ->willReturn(true);

        $this->assertTrue($this->configuration->isAdminOnlyModeEnabled());
    }

    public function testIsEnabledForAdminReadsTheDefaultScopeRegardlessOfAnyResolvedStore(): void
    {
        $this->scopeConfig->expects($this->once())
            ->method('isSetFlag')
            ->with('smartcart/general/enabled', 'default')
            ->willReturn(true);

        $this->assertTrue($this->configuration->isEnabledForAdmin());
    }
}
