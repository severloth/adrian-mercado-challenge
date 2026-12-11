<?php

namespace App\Modules\IAM\Services;

use App\Modules\IAM\Contracts\UserDirectoryContract;
use App\Modules\IAM\Models\User;

class EloquentUserDirectory implements UserDirectoryContract
{
    public function displayNames(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter($userIds)));

        if ($ids === []) {
            return [];
        }

        return User::query()->whereIn('id', $ids)->pluck('name', 'id')->all();
    }
}
