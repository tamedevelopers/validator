<?php

use Tamedevelopers\Validator\Validator;
include_once __DIR__ . "/form.php";

return $form->token(true)->error(false)->rules([
    "string|name"       => 'Please enter a name',
    "str_len|name|<|5"  => 'Name should be more than five(5) characters',
    "email|email"       => 'Please enter a valid email address',
    "int:age"           => 'Age is required',
    "int:age:<:16"      => 'Sorry! you must be 16yrs and above to use this site',
    "float:amount"      => 'Enter Loan Amount',
    "array:activities"  => 'Select one or more activities',
    "string:message"    => 'Message cannot be empty',
    "enum:terms"        => 'Accept terms and condition',
    "file:attachment"   => $attachment->filter(401),
])->validate(function(Validator $response){
    return $response->json([
        'status'    => 'error',
        'message'   => $response->getMessage(),
        'class'     => $response->getClass()
    ]);
})->save(function(Validator $response){
    // access the form data
    $param = $response->param;
    
    // access parent scope data\ $data
    $attribute = $response->getAttribute();
    
    return $response->json([
        'status'    => 'success',
        'message'   => "Submitted Successfully",
        'class'     => $response->getClass()
    ]);
});

