<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class LoginAuthenticatorTest extends TestCase
{
    public function testAuthenticatesUserWhenPasswordMatches(): void
    {
        $user = $this->userRecord();
        $repository = new StubLoginUserRepository($user);
        $authenticator = new LoginAuthenticator($repository);

        self::assertSame($user, $authenticator->authenticate('buyer@example.com', 'correct-password'));
    }

    public function testReturnsNullWhenUserDoesNotExist(): void
    {
        $authenticator = new LoginAuthenticator(new StubLoginUserRepository(null));

        self::assertNull($authenticator->authenticate('missing@example.com', 'correct-password'));
    }

    public function testReturnsNullWhenPasswordDoesNotMatch(): void
    {
        $authenticator = new LoginAuthenticator(new StubLoginUserRepository($this->userRecord()));

        self::assertNull($authenticator->authenticate('buyer@example.com', 'wrong-password'));
    }

    public function testPassesEmailToRepository(): void
    {
        $repository = new SpyLoginUserRepository($this->userRecord());
        $authenticator = new LoginAuthenticator($repository);

        $authenticator->authenticate('buyer@example.com', 'correct-password');

        self::assertSame(['buyer@example.com'], $repository->requestedEmails);
    }

    public function testPropagatesRepositoryDatabaseErrors(): void
    {
        $repository = new StubLoginUserRepository(null, new PDOException('database unavailable'));
        $authenticator = new LoginAuthenticator($repository);

        $this->expectException(PDOException::class);
        $authenticator->authenticate('buyer@example.com', 'correct-password');
    }

    /**
     * @return array{id: int, name: string, email: string, password_hash: string}
     */
    private function userRecord(): array
    {
        return [
            'id' => 7,
            'name' => 'Buyer',
            'email' => 'buyer@example.com',
            'password_hash' => password_hash('correct-password', PASSWORD_DEFAULT),
        ];
    }
}

final class StubLoginUserRepository implements LoginUserRepository
{
    /**
     * @param array{id: int|string, name: string, email: string, password_hash: string}|null $user
     */
    public function __construct(private ?array $user, private ?PDOException $exception = null)
    {
    }

    public function findByEmail(string $email): ?array
    {
        if ($this->exception !== null) {
            throw $this->exception;
        }

        return $this->user;
    }
}

final class SpyLoginUserRepository implements LoginUserRepository
{
    /** @var list<string> */
    public array $requestedEmails = [];

    /**
     * @param array{id: int|string, name: string, email: string, password_hash: string} $user
     */
    public function __construct(private array $user)
    {
    }

    public function findByEmail(string $email): ?array
    {
        $this->requestedEmails[] = $email;

        return $this->user;
    }
}
