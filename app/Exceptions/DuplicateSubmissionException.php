<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown when an idempotency-token check or a status check inside a
 * DB::transaction() closure detects that the action was already performed
 * (double-click, network retry, or a genuinely already-processed record).
 *
 * IMPORTANT: this must be thrown, not returned via `return back()...` from
 * inside a DB::transaction(function () { ... }) closure. A `return` inside
 * that closure only exits the closure - it does NOT stop the outer
 * controller method, which will fall through to whatever it does after
 * DB::transaction(...) (often a success message). Throwing rolls back the
 * transaction and is caught by the controller's own catch block, which is
 * how the friendly message actually reaches the user.
 */
class DuplicateSubmissionException extends Exception
{
}
