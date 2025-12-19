<?php

namespace PhpStanReturnTypes\Tests\Responses;

class ErrorResponse implements ResponseType
{
    public function getStatus(): int
    {
        return 501;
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
        return "OOh, something went wrong";
    }

}