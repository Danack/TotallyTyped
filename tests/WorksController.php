<?php

// All of the methods in this controller should be correct
class WorksController
{
    // No return types at all
    function foo1(): OkResponse
    {
        return new OkResponse();
    }

    function foo2($input): OkResponse|ErrorResponse
    {
        if ($input) {
            return new OkResponse();
        }
        return new ErrorResponse();
    
    }
}