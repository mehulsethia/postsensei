<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Exceptions\Intelligence\IntelligenceException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns an Intelligence service failure into what the page expects: field errors for a form,
 * a toast for anything else, or a JSON error for the requests the page sends with useHttp.
 */
trait HandlesIntelligenceErrors
{
    /**
     * @throws ValidationException
     */
    protected function backWithIntelligenceError(IntelligenceException $exception): RedirectResponse
    {
        if ($exception->errorCode === 'not_found') {
            abort(Response::HTTP_NOT_FOUND);
        }

        $fieldErrors = $this->intelligenceFieldErrors($exception);

        if ($fieldErrors !== []) {
            throw ValidationException::withMessages($fieldErrors);
        }

        return back()->with('flash.error', $exception->userMessage());
    }

    protected function intelligenceJsonError(IntelligenceException $exception): JsonResponse
    {
        return response()->json([
            'message' => $exception->userMessage(),
            'code' => $exception->errorCode,
            'errors' => $this->intelligenceFieldErrors($exception),
            'request_id' => $exception->requestId,
        ], $exception->status);
    }

    /**
     * The service's field paths, renamed to the form's fields (`attributes.terms` → `terms`).
     * A stale edit becomes an error on the form itself.
     *
     * @return array<string, string>
     */
    private function intelligenceFieldErrors(IntelligenceException $exception): array
    {
        if ($exception->errorCode === 'version_conflict') {
            return ['expected_version' => $exception->userMessage()];
        }

        if (! $exception->isValidation()) {
            return [];
        }

        return collect($exception->fieldErrors())
            ->mapWithKeys(fn (string $message, string $field): array => [Str::after($field, 'attributes.') => $message])
            ->all();
    }
}
