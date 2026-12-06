<?php

declare(strict_types=1);

namespace App\Core;

/**
 * A business rule said no (e.g. "Not enough paper"). Services throw it;
 * controllers catch it and show the message as a flash message.
 */
final class UserError extends \RuntimeException
{
}
