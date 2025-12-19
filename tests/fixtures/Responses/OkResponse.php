<?php

namespace PhpStanReturnTypes\Tests\Responses;

class OkResponse implements ResponseType
{
    public function getStatus(): int
    {
        return 200;
    }

    public function getHeaders(): array
    {
        $standardHeaders = [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'no-cache, no-store',
        ];

        return $standardHeaders;
    }

    public function getBody(): string
    {
        return "Hello";
    }

}