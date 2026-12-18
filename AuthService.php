<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;

/**
 * The login and register rules, kept out of the controller so they can be unit tested.
 */
final class AuthService
{
    public function __construct(private User $users)
    {
    }

    /**
     * Check the email and password.
     * Gives back the user row, or throws AuthException with a message for the user.
     *
     * @return array<string, mixed>
     */
    public function attempt(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);

        // Same message for "no such email" and "wrong password", so nobody can find out which emails exist
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            throw new AuthException('Wrong email or password.');
        }

        if ((int) $user['is_active'] !== 1) {
            throw new AuthException('Your account is blocked. Please contact the admin.');
        }

        // Upgrade old hashes automatically when PHP's default algorithm gets stronger
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        return $user;
    }

    /**
     * Create a student account. The data must already be validated.
     *
     * @param array{full_name: string, email: string, password: string, student_id?: ?string, phone?: ?string} $data
     */
    public function register(array $data): int
    {
        return $this->users->create([
            'full_name'     => $data['full_name'],
            'student_id'    => $data['student_id'] ?? null,
            'email'         => $data['email'],
            'phone'         => $data['phone'] ?? null,
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);
    }
}
