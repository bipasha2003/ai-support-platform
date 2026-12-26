<?php

namespace App\Modules\Integrations\Http\Middleware;

use App\Modules\Integrations\Models\IdempotencyKey;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Lets a client safely repeat a request when it did not get an answer.
 *
 * The key is saved in the same transaction as the work. A second request with
 * the same key waits for the first one, then gets the same answer. If the work
 * fails, the key disappears with it, so the client can try again.
 */
class Idempotent
{
    public function __construct(private CurrentOrganization $current) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if ($key === null) {
            return $next($request);
        }

        abort_if($key === '' || strlen($key) > 200, 422, __('Idempotency-Key must have 1 to 200 characters.'));

        $hash = hash('sha256', $request->method().' '.$request->path()."\n".$request->getContent());

        DB::beginTransaction();

        try {
            // Waits here while another request with this key is still running.
            $isNew = IdempotencyKey::query()->insertOrIgnore([
                'organization_id' => $this->current->id(),
                'key' => $key,
                'request_hash' => $hash,
                'created_at' => now(),
            ]) === 1;

            $saved = IdempotencyKey::query()->where('key', $key)->firstOrFail();
            $response = $isNew ? $next($request) : $this->replay($saved, $hash);

            if ($isNew && $response->isSuccessful()) {
                $saved->update(['response_status' => $response->getStatusCode(), 'response_body' => $response->getContent()]);
            }

            $response->isSuccessful() ? DB::commit() : DB::rollBack();

            return $response;
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }
    }

    private function replay(IdempotencyKey $saved, string $hash): Response
    {
        abort_unless(hash_equals($saved->request_hash, $hash), 422, __('This Idempotency-Key was already used for a different request.'));

        return response($saved->response_body, $saved->response_status ?? 200, [
            'Content-Type' => 'application/vnd.api+json',
            'Idempotency-Replayed' => 'true',
        ]);
    }
}
