<?php

namespace App\DTO;

use Illuminate\Foundation\Http\FormRequest;

final readonly class UserDTO
{
    public function __construct(
        public string $username,
        public string $email,
        public string $password
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self(
            $request->string('username')->toString(),
            $request->string('email')->toString(),
            $request->string('password')->toString()
        );
    }

    /**
     * @return array{username: string, email: string, password: string}
     */
    public function attributes(): array
    {
        return [
            'username' => $this->username,
            'email' => $this->email,
            'password' => $this->password,
        ];
    }
}
