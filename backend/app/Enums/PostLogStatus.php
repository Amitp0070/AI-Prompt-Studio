<?php

namespace App\Enums;

/**
 * Outcome of one attempt to post a prompt to one social account.
 */
enum PostLogStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
}
