<?php

declare(strict_types=1);

namespace Debi\Resource;

use Debi\DebiObject;

/**
 * Card metadata inferred from the first digits of a card number, as returned
 * by {@see \Debi\Service\PaymentMethodService::lookupBin()}.
 *
 * @property ?string $network
 * @property ?int    $length
 * @property ?string $validation
 */
final class CreditCardBin extends DebiObject
{
}
