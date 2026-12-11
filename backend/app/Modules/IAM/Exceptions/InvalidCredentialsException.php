<?php

namespace App\Modules\IAM\Exceptions;

use RuntimeException;

class InvalidCredentialsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('iam.errors.invalid_credentials'));
    }
}