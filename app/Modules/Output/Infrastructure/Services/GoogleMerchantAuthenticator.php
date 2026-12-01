<?php

namespace App\Modules\Output\Infrastructure\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Client;

class GoogleMerchantAuthenticator
{
    private const string SCOPE_CONTENT = 'https://www.googleapis.com/auth/content';

    protected Client $client;

    public function __construct()
    {
        $this->client = new Client();
        $this->client->setAuthConfig($this->keyFilePath());
        $this->client->addScope(self::SCOPE_CONTENT);
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    /**
     * Credentials для нового Merchant API (ProductInputsServiceClient).
     */
    public function getCredentials(): ServiceAccountCredentials
    {
        return new ServiceAccountCredentials(
            [self::SCOPE_CONTENT],
            $this->keyFilePath(),
        );
    }

    /**
     * OAuth access token сервисного аккаунта для прямых HTTP-вызовов Merchant API.
     */
    public function getAccessToken(): string
    {
        $token = $this->getCredentials()->fetchAuthToken();

        return (string) ($token['access_token'] ?? '');
    }

    private function keyFilePath(): string
    {
        return storage_path('app/google/' . config('shop.google.auth_json'));
    }
}
