<?php declare(strict_types=1);

namespace Yireo\CustomerValidatorPool\Model;

class ValidationSkipState
{
    private bool $skipped = false;

    /**
     * @return bool
     */
    public function isSkipped(): bool
    {
        return $this->skipped;
    }

    /**
     * @param bool $skipped
     * @return void
     */
    public function setSkipped(bool $skipped): void
    {
        $this->skipped = $skipped;
    }
}
