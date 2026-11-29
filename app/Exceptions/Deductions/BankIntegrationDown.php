<?php

declare(strict_types=1);

namespace App\Exceptions\Deductions;

use RuntimeException;

/**
 * The bank's API did not answer (GS7-05, B6-06). Nothing was taken or paid: deductions continue
 * with Excel files and a transfer goes back to ready for another try.
 */
final class BankIntegrationDown extends RuntimeException {}
