<?php
declare(strict_types=1);

namespace MageOS\SocialLogin\Model;

use Magento\Customer\Api\Data\CustomerInterface;

class LinkResult
{
    private function __construct(
        public readonly ?CustomerInterface $customer,
        public readonly string $reason = ''
    ) {
    }

    public static function loggedIn(CustomerInterface $customer): self
    {
        return new self($customer);
    }

    /**
     * Customer input needed (missing/unverified email, missing names or details refused by Magento).
     *
     * @param string $reason Why Magento refused the details, shown to the customer
     */
    public static function pending(string $reason = ''): self
    {
        return new self(null, $reason);
    }

    public function isPending(): bool
    {
        return $this->customer === null;
    }
}
