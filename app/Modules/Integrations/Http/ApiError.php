<?php

namespace App\Modules\Integrations\Http;

use App\Modules\Tickets\Exceptions\TicketRuleViolation;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Turns every failure into the JSON:API error format.
 */
class ApiError
{
    public static function render(Throwable $exception): JsonResponse
    {
        if ($exception instanceof ValidationException) {
            $errors = [];

            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $errors[] = [
                        'status' => '422',
                        'title' => Response::$statusTexts[422],
                        'detail' => $message,
                        'source' => str_starts_with($field, 'data')
                            ? ['pointer' => '/'.str_replace('.', '/', $field)]
                            : ['parameter' => preg_replace('/\.([^.]+)/', '[$1]', $field)],
                    ];
                }
            }

            return self::response(422, $errors);
        }

        $status = match (true) {
            $exception instanceof AuthenticationException => 401,
            $exception instanceof TicketRuleViolation => 409,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => 500,
        };

        $detail = match ($status) {
            401 => __('Send a valid API token in the Authorization header.'),
            404 => __('This does not exist.'),
            500 => __('Something went wrong on our side.'),
            default => $exception->getMessage(),
        };

        return self::response(
            $status,
            [array_filter(['status' => (string) $status, 'title' => Response::$statusTexts[$status] ?? 'Error', 'detail' => $detail])],
            $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $errors
     * @param  array<string, mixed>  $headers
     */
    private static function response(int $status, array $errors, array $headers = []): JsonResponse
    {
        return new JsonResponse(['errors' => $errors], $status, [...$headers, 'Content-Type' => 'application/vnd.api+json'], JSON_UNESCAPED_SLASHES);
    }
}
