<?php

namespace App\Modules\IAM\DataObjects;

final readonly class RegisterUserData
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data['name'], $data['email'], $data['password']);
    }
}
