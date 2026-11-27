<?php
declare(strict_types=1);

it('authenticates a user when the password matches', function (): void {
    $user = [
        'id' => 7,
        'name' => 'Buyer',
        'email' => 'buyer@example.com',
        'password_hash' => password_hash('correct-password', PASSWORD_DEFAULT),
    ];
    $repository = new class($user) implements LoginUserRepository {
        public function __construct(private array $user)
        {
        }

        public function findByEmail(string $email): ?array
        {
            return $this->user;
        }
    };

    expect((new LoginAuthenticator($repository))->authenticate('buyer@example.com', 'correct-password'))
        ->toBe($user);
});

it('rejects a password that does not match', function (): void {
    $repository = new class implements LoginUserRepository {
        public function findByEmail(string $email): ?array
        {
            return [
                'id' => 7,
                'name' => 'Buyer',
                'email' => $email,
                'password_hash' => password_hash('correct-password', PASSWORD_DEFAULT),
            ];
        }
    };

    expect((new LoginAuthenticator($repository))->authenticate('buyer@example.com', 'wrong-password'))
        ->toBeNull();
});

it('rejects an email with no matching user', function (): void {
    $repository = new class implements LoginUserRepository {
        public function findByEmail(string $email): ?array
        {
            return null;
        }
    };

    expect((new LoginAuthenticator($repository))->authenticate('missing@example.com', 'any-password'))
        ->toBeNull();
});
