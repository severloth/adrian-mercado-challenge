<?php

namespace App\Modules\IAM\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

class InvalidCredentialsException extends RuntimeException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct(__('iam.errors.invalid_credentials'));
    }
}
