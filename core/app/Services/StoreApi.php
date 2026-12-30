<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin client for the englishmoja.com CRM API (/api/crm/v1).
 * Every method returns the decoded JSON body or throws StoreApiException.
 */
class StoreApi
{
    public function configured(): bool
    {
        return (string) config('services.englishmoja.token') !== '';
    }

    /** GET /products — one page, ordered by id. */
    public function products(int $afterId = 0, int $perPage = 100): array
    {
        return $this->send('get', 'products', ['after_id' => max(0, $afterId), 'per_page' => max(1, min(100, $perPage))]);
    }

    /**
     * POST /stock/check — read only, nothing is reserved.
     *
     * @param  int[]  $productIds  1–100 ids
     * @return array<int,array> product id => stock row
     */
    public function checkStock(array $productIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        $out = [];
        foreach (array_chunk($ids, 100) as $chunk) {
            foreach ($this->send('post', 'stock/check', ['product_ids' => $chunk])['data'] ?? [] as $row) {
                $out[(int) $row['main_product_id']] = $row;
            }
        }

        return $out;
    }

    /** POST /stock/deduct — idempotent per operation_id. */
    public function deduct(string $operationId, string $reference, string $reason, array $items): array
    {
        return $this->send('post', 'stock/deduct', [
            'operation_id' => $operationId,
            'reference' => $reference,
            'reason' => $reason,
            'items' => $items,
        ]);
    }

    /** POST /stock/restore — without items restores everything still deducted. */
    public function restore(string $operationId, string $reference, string $deductionOperationId, string $reason, ?array $items = null): array
    {
        return $this->send('post', 'stock/restore', array_filter([
            'operation_id' => $operationId,
            'reference' => $reference,
            'deduction_operation_id' => $deductionOperationId,
            'reason' => $reason,
            'items' => $items,
        ], fn ($v) => $v !== null));
    }

    private function send(string $method, string $path, array $data): array
    {
        if (! $this->configured()) {
            throw new StoreApiException('CRM_API_TOKEN is empty', 'NOT_CONFIGURED');
        }

        // Reads (product list, stock check) change nothing, so a dropped or slow
        // connection is retried twice. Deduct/restore are never auto-retried here:
        // a failed one is kept and resent from the stock log with the same operation_id.
        $client = $this->client();
        if ($method === 'get' || $path === 'stock/check') {
            $client->retry(3, 800, fn ($e) => $e instanceof ConnectionException, throw: false);
        }

        try {
            $response = $client->{$method}($path, $data);
        } catch (ConnectionException $e) {
            Log::warning('englishmoja API connection failed', ['path' => $path, 'error' => $e->getMessage()]);
            throw new StoreApiException($e->getMessage(), 'NETWORK_ERROR');
        }

        $body = $response->json();
        if ($response->successful() && is_array($body) && ($body['status'] ?? false) === true) {
            return $body;
        }

        throw $this->error($response, is_array($body) ? $body : []);
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config('services.englishmoja.url').'/api/crm/v1/')
            ->withToken((string) config('services.englishmoja.token'))
            ->acceptJson()
            ->asJson()
            ->timeout(config('services.englishmoja.timeout', 15))
            ->connectTimeout(8);
    }

    private function error(Response $response, array $body): StoreApiException
    {
        $code = $body['code'] ?? match ($response->status()) {
            401 => 'UNAUTHORIZED',
            422 => 'VALIDATION_ERROR',
            429 => 'TOO_MANY_REQUESTS',
            503 => 'CRM_NOT_CONFIGURED',
            default => 'HTTP_'.$response->status(),
        };
        $message = (string) ($body['message'] ?? $response->reason());
        if (! empty($body['errors']) && is_array($body['errors'])) {
            $first = collect($body['errors'])->flatten()->first();
            $message .= $first ? ' '.$first : '';
        }

        return new StoreApiException($message, $code, $response->status(), $body['request_id'] ?? null, $body);
    }
}
