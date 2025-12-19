<?php

namespace PhpStanReturnTypes\Tests;

use PhpStanReturnTypes\Tests\Responses\ErrorResponse;
use PhpStanReturnTypes\Tests\Responses\OkResponse;
use PhpStanReturnTypes\Tests\Responses\SpecificOkResponse;

// Function with missing return type
function functionWithoutReturnType()
{
    return new OkResponse();
}

// Function with correct return type
function functionWithCorrectReturnType(): OkResponse
{
    return new OkResponse();
}

// Function with parent type instead of exact type
function functionWithParentType(): OkResponse
{
    return new SpecificOkResponse();
}

// Function with incomplete union type
function functionWithIncompleteUnion(): OkResponse
{
    if (rand(0, 1)) {
        return new ErrorResponse();
    }
    
    return new OkResponse();
}

// Function with incompatible return type
function functionWithIncompatibleType(): OkResponse
{
    return new \StdClass();
}

