<?php

namespace App\Services\PartnerCenter;

use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PartnerCenterClient
{
    public function getAccessToken(Tenant $tenant): ?string
    {
        $clientId = $tenant->partner_center_client_id;
        $clientSecret = $tenant->partner_center_client_secret;
        $tenantId = $tenant->partner_center_tenant_id;

        if (! $clientId || ! $clientSecret || ! $tenantId) {
            Log::warning('Partner Center credentials missing for tenant', ['tenant_id' => $tenant->id]);

            return null;
        }

        $authUrl = config('partner_center.auth_url').'/'.$tenantId.'/oauth2/token';
        $resource = 'https://api.partnercenter.microsoft.com';

        $response = Http::asForm()->post($authUrl, [
            'grant_type' => 'client_credentials',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'resource' => $resource,
        ]);

        if (! $response->successful()) {
            Log::error('Partner Center auth failed', [
                'tenant_id' => $tenant->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        }

        $data = $response->json();

        return $data['access_token'] ?? null;
    }

    public function getCustomerSubscriptions(string $customerTenantId, Tenant $regionTenant): array
    {
        $token = $this->getAccessToken($regionTenant);
        if (! $token) {
            return [];
        }

        $baseUrl = config('partner_center.base_url');
        $url = "{$baseUrl}/v1/customers/{$customerTenantId}/subscriptions";

        $response = Http::withToken($token)
            ->get($url);

        if (! $response->successful()) {
            Log::error('Partner Center get subscriptions failed', [
                'customer_tenant_id' => $customerTenantId,
                'status' => $response->status(),
            ]);

            return [];
        }

        $data = $response->json();

        return $data['items'] ?? [];
    }

    public function updateSubscriptionQuantity(
        string $customerTenantId,
        string $subscriptionId,
        int $quantity,
        Tenant $regionTenant
    ): bool {
        $token = $this->getAccessToken($regionTenant);
        if (! $token) {
            return false;
        }

        $baseUrl = config('partner_center.base_url');
        $url = "{$baseUrl}/v1/customers/{$customerTenantId}/subscriptions/{$subscriptionId}";

        $response = Http::withToken($token)
            ->patch($url, [
                'Quantity' => $quantity,
            ]);

        if (! $response->successful()) {
            Log::error('Partner Center update quantity failed', [
                'customer_tenant_id' => $customerTenantId,
                'subscription_id' => $subscriptionId,
                'status' => $response->status(),
            ]);

            return false;
        }

        return true;
    }
}
