<?php

namespace App\Modules\IAM\Contracts;

interface UserDirectoryContract
{
    public function displayNames(array $userIds): array;
}
