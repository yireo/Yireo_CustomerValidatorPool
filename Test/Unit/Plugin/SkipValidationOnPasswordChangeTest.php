<?php declare(strict_types=1);

namespace Yireo\CustomerValidatorPool\Test\Unit\Plugin;

use Magento\Customer\Api\AccountManagementInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Yireo\CustomerValidatorPool\Model\ValidationSkipState;
use Yireo\CustomerValidatorPool\Plugin\SkipValidationOnPasswordChange;

class SkipValidationOnPasswordChangeTest extends TestCase
{
    public function testValidationIsSkippedDuringPasswordChange(): void
    {
        $state = new ValidationSkipState();
        $plugin = new SkipValidationOnPasswordChange($state);
        $subject = $this->createMock(AccountManagementInterface::class);

        $calls = [];
        $proceed = function (...$arguments) use ($state, &$calls) {
            $calls[] = [$state->isSkipped(), $arguments];
            return true;
        };

        $this->assertTrue($plugin->aroundChangePassword($subject, $proceed, 'jane@example.com', 'old', 'new'));
        $this->assertTrue($plugin->aroundChangePasswordById($subject, $proceed, 42, 'old', 'new'));

        $this->assertSame([
            [true, ['jane@example.com', 'old', 'new']],
            [true, [42, 'old', 'new']],
        ], $calls);
        $this->assertFalse($state->isSkipped());
    }

    public function testSkipStateIsResetAfterException(): void
    {
        $state = new ValidationSkipState();
        $plugin = new SkipValidationOnPasswordChange($state);
        $subject = $this->createMock(AccountManagementInterface::class);
        $proceed = function () {
            throw new RuntimeException('Password change failed');
        };

        try {
            $plugin->aroundChangePasswordById($subject, $proceed, 42, 'old', 'new');
            $this->fail('Expected exception was not thrown');
        } catch (RuntimeException $exception) {
            $this->assertSame('Password change failed', $exception->getMessage());
        }

        $this->assertFalse($state->isSkipped());
    }
}
