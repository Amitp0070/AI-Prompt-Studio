<?php

namespace App\Enums;

/**
 * Lifecycle of a generated prompt.
 *
 * - Pending: the prompt has been generated and persisted, but has
 *   not yet been delivered to all configured social accounts.
 * - Posted:  every configured social account has either succeeded
 *   or failed; the prompt is no longer eligible for retry by the
 *   scheduler.
 */
enum PromptStatus: string
{
    case Pending = 'pending';
    case Posted = 'posted';
}
