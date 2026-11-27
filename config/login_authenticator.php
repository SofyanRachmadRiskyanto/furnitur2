<?php
declare(strict_types=1);

interface LoginUserRepository
{
    /**
     * @return array{id: int|string, name: string, email: string, password_hash: string}|null
     */
    public function findByEmail(string $email): ?array;
}

final class PdoLoginUserRepository implements LoginUserRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, email, password_hash FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }
}

final class LoginAuthenticator
{
    public function __construct(private LoginUserRepository $users)
    {
    }

    /**
     * @return array{id: int|string, name: string, email: string, password_hash: string}|null
     */
    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->users->findByEmail($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        return $user;
    }
}
