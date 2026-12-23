<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** A valid, authorised request that a business rule refuses. */
class DomainRuleException extends RuntimeException
{
    public function __construct(public readonly string $rule, string $message, public readonly int $status = 409)
    {
        parent::__construct($message);
    }

    public function report(): bool
    {
        return true; // Expected outcome, so keep it out of the error log.
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $this->getMessage(), 'code' => $this->rule], $this->status);
        }

        return back()->withInput()->with('error', $this->getMessage());
    }
}
