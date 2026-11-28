<?php declare(strict_types=1);

namespace Yireo\CustomerValidatorPool\Plugin;

use Magento\Customer\Api\AccountManagementInterface;
use Yireo\CustomerValidatorPool\Model\ValidationSkipState;

class SkipValidationOnPasswordChange
{
    /**
     * @param ValidationSkipState $validationSkipState
     */
    public function __construct(
        private readonly ValidationSkipState $validationSkipState
    ) {
    }

    /**
     * @param AccountManagementInterface $subject
     * @param callable $proceed
     * @param mixed ...$arguments
     * @return mixed
     */
    public function aroundChangePassword(AccountManagementInterface $subject, callable $proceed, ...$arguments)
    {
        return $this->proceedWithoutValidation($proceed, $arguments);
    }

    /**
     * @param AccountManagementInterface $subject
     * @param callable $proceed
     * @param mixed ...$arguments
     * @return mixed
     */
    public function aroundChangePasswordById(AccountManagementInterface $subject, callable $proceed, ...$arguments)
    {
        return $this->proceedWithoutValidation($proceed, $arguments);
    }

    /**
     * @param callable $proceed
     * @param array<int|string, mixed> $arguments
     * @return mixed
     */
    private function proceedWithoutValidation(callable $proceed, array $arguments)
    {
        $previousState = $this->validationSkipState->isSkipped();
        $this->validationSkipState->setSkipped(true);

        try {
            return $proceed(...$arguments);
        } finally {
            $this->validationSkipState->setSkipped($previousState);
        }
    }
}
