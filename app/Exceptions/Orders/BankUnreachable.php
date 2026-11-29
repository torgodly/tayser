<?php

declare(strict_types=1);

namespace App\Exceptions\Orders;

use RuntimeException;

/**
 * The customer's bank did not answer while pinning an order's plan; the order goes on hold.
 */
final class BankUnreachable extends RuntimeException {}
