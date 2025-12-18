<?php

namespace PhpStanReturnTypes\Tests;

use PhpStanReturnTypes\Tests\Responses\ErrorResponse;
use PhpStanReturnTypes\Tests\Responses\OkResponse;
use PhpStanReturnTypes\Tests\Responses\SpecificOkResponse;

// All of the methods in this controller have errors
class ErrorsController
{
    // No return types at all
    function foo1()
    {

    }

    // Errors because SpecificOkResponse should be the exact type, not parent OkResponse
    function foo2(): OkResponse
    {
        return new SpecificOkResponse();
    }

    // Errors because ErrorResponse is not included in the return type
    function foo3(): OkResponse
    {
        if (rand(0, 1)) {
            return new ErrorResponse();
        }
        
        return new OkResponse();
    }


    // Errors because StdClass is not compatible with OkResponse
    function foo4(): OkResponse
    {
        return new \StdClass();
    }
    
}