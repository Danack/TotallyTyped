<?php

namespace PhpStanReturnTypes\Tests\Responses;

// This controller has methods that return parent types instead of exact types
class ParentTypeController
{
    // Should return OkResponse but declares object (parent type)
    public function getResponse(): object
    {
        return new OkResponse();
    }

    // Should return OkResponse but declares ResponseType (interface/parent type)
    public function getTypedResponse(): ResponseType
    {
        return new OkResponse();
    }
}

