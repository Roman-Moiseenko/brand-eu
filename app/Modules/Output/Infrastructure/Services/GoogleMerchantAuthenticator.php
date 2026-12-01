<?php

namespace App\Modules\Output\Infrastructure\Services;
use Google\Client;

class GoogleMerchantAuthenticator
{
    protected Client $client;

    public function __construct()
    {
        $this->client = new Client();
        $fileName = config('shop.google.auth_json');
        $this->client->setAuthConfig(storage_path('app/google/' . $fileName));
        $this->client->addScope('https://www.googleapis.com/auth/content');
    }

    public function getClient(): Client
    {
        return $this->client;
    }

}
