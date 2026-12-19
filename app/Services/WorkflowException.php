<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** An item status change that is not allowed (see ItemWorkflow::TRANSITIONS). */
final class WorkflowException extends RuntimeException
{
}
