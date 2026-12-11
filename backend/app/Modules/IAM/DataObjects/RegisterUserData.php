<?php

namespace App\Modules\IAM\DataObjects;

final readonly class RegisterUserData
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
    ) {
    }

    /** @param array{name: string, email: string, password: string} $data */
    public static function fromArray(array $data): self
    {
        return new self($data['name'], $data['email'], $data['password']);
    }
}