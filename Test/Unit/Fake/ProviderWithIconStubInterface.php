<?php
declare(strict_types=1);

namespace MageOS\SocialLogin\Test\Unit\Fake;

use MageOS\SocialLogin\Api\ProviderIconInterface;
use MageOS\SocialLogin\Api\ProviderInterface;

/**
 * Mockable combination of the two interfaces, portable across PHPUnit versions
 * (createMockForIntersectionOfInterfaces() needs PHPUnit 10.1+).
 */
interface ProviderWithIconStubInterface extends ProviderInterface, ProviderIconInterface
{
}
