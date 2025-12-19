<?php

namespace PhpStanReturnTypes\Tests\Responses;
interface ResponseType
{
    public function getStatus(): int;

    public function getHeaders(): array;

    public function getBody(): string;
}