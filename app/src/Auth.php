<?php

declare(strict_types=1);

namespace Skybug;

/** Panel accounts, sign-in and form tokens. */
final class Auth
{
    public const MIN_PASSWORD = 10;
    private const IDLE = 8 * 3600;
    private const NOTE_EVERY = 300;
    private const WINDOW = 15 * 60;
    private const TRIES_PER_ACCOUNT = 5;
    private const TRIES_PER_ADDRESS = 30;

    private const USERS = 'users';
    private const OWNER = 'owner';
    private const TRIES = 'sign-in-attempts';

    private Storage $storage;

    public function __construct(private Platform $platform)
    {
        $this->storage = $platform->storage;
    }

    /** @return list<array{id:string,name:string,email:string,hash:string}> */
    public function users(): array
    {
        return $this->storage->read(self::USERS);
    }

    public function user(array &$session): ?array
    {
        if (!isset($session['uid'], $session['mark'], $session['seen']) || $session['seen'] < time() - self::IDLE) {
            $this->signOut($session);
            return null;
        }
        foreach ($this->users() as $u) {
            if ($u['id'] === $session['uid'] && hash_equals(self::mark($u), $session['mark'])) {
                if ($session['seen'] < time() - self::NOTE_EVERY) {
                    $session['seen'] = time();
                }
                return $u;
            }
        }
        $this->signOut($session);
        return null;
    }

    public function signIn(array $user, array &$session): void
    {
        $session = ['uid' => $user['id'], 'mark' => self::mark($user), 'seen' => time(), 'csrf' => bin2hex(random_bytes(32))];
    }

    public function signOut(array &$session): void
    {
        unset($session['uid'], $session['mark'], $session['seen']);
    }

    public function token(array &$session): string
    {
        return $session['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function check(string $email, string $password): ?array
    {
        $match = null;
        foreach ($this->users() as $u) {
            if ($u['email'] === self::normal($email)) {
                $match = $u;
            }
        }
        // Always do the slow check, so timing does not reveal which emails exist.
        $ok = password_verify($password, $match['hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        return $ok ? $match : null;
    }

    /** Counts this attempt. False means there were too many already. */
    public function allowAttempt(string $email, string $ip): bool
    {
        return $this->storage->locked(self::TRIES, function () use ($email, $ip): bool {
            $since = time() - self::WINDOW;
            $tries = array_filter(array_map(
                static fn (array $times): array => array_values(array_filter($times, static fn (int $t): bool => $t > $since)),
                $this->storage->read(self::TRIES)
            ));
            [$account, $address] = [$this->accountKey($email, $ip), hash('sha256', $ip)];
            $allowed = count($tries[$account] ?? []) < self::TRIES_PER_ACCOUNT && count($tries[$address] ?? []) < self::TRIES_PER_ADDRESS;
            if ($allowed) {
                $tries[$account][] = $tries[$address][] = time();
            }
            $this->storage->write(self::TRIES, $tries);
            return $allowed;
        });
    }

    public function forgetAttempts(string $email, string $ip): void
    {
        $this->storage->locked(self::TRIES, function () use ($email, $ip): void {
            $tries = $this->storage->read(self::TRIES);
            unset($tries[$this->accountKey($email, $ip)]);
            $this->storage->write(self::TRIES, $tries);
        });
    }

    public function prepareSetupKey(): void
    {
        $file = $this->platform->keyFile;
        if ($file !== '' && !is_file($file)) {
            JsonFile::ensureDir(dirname($file));
            file_put_contents($file, bin2hex(random_bytes(12)) . "\n");
            chmod($file, 0600);
        }
    }

    /** What is wrong with the owner's sign-in in the Vercel settings, or null. */
    public function ownerProblem(): ?string
    {
        [$email, $password] = [$this->platform->adminEmail, $this->platform->adminPassword];
        return match (true) {
            $email === '' && $password === '' => 'Add ADMIN_EMAIL and ADMIN_PASSWORD.',
            !filter_var($email, FILTER_VALIDATE_EMAIL) => 'Set ADMIN_EMAIL to a full email address, like name@example.com.',
            default => ($e = self::passwordErrors($password)) ? 'Change ADMIN_PASSWORD. ' . $e['password'] : null,
        };
    }

    /**
     * Gives the owner the sign-in from the Vercel settings. Each value is used once, so a password
     * changed in the panel stays changed, and a new one in Vercel resets a forgotten one.
     */
    public function applyOwner(): void
    {
        if (!$this->platform->hosted || $this->ownerProblem() !== null) {
            return;
        }
        $this->storage->locked(self::USERS, function (): void {
            [$email, $password] = [self::normal($this->platform->adminEmail), $this->platform->adminPassword];
            $users = $this->users();
            $used = $this->storage->read(self::OWNER);
            if ($users && $used && $used['email'] === $email && password_verify($password, $used['hash'])) {
                return;
            }
            $at = array_search($email, array_column($users, 'email'), true);
            if ($at === false && $used) {
                $at = array_search($used['id'], array_column($users, 'id'), true);
            }
            $at = $at === false ? count($users) : $at;
            $users[$at] = ['email' => $email, 'hash' => password_hash($password, PASSWORD_DEFAULT)]
                + ($users[$at] ?? ['id' => bin2hex(random_bytes(8)), 'name' => 'Admin']);
            $this->storage->write(self::USERS, $users);
            $this->storage->write(self::OWNER, ['id' => $users[$at]['id'], 'email' => $email, 'hash' => $users[$at]['hash']]);
        });
    }

    /** @return array{user:?array,errors:array<string,string>} */
    public function createFirst(string $key, string $name, string $email, string $password): array
    {
        $file = $this->platform->keyFile;
        $real = !$this->platform->hosted && is_file($file) ? trim((string) file_get_contents($file)) : '';
        if ($real === '' || !hash_equals($real, trim($key))) {
            return ['user' => null, 'errors' => ['key' => 'This key doesn’t match the one in storage/setup-key.txt.']];
        }
        $r = $this->add($name, $email, $password, true);
        if ($r['user']) {
            unlink($file);
        }
        return $r;
    }

    /** @return array{user:?array,errors:array<string,string>} */
    public function add(string $name, string $email, string $password, bool $first = false): array
    {
        $name = trim($name);
        $email = self::normal($email);
        $errors = [];
        if ($name === '' || mb_strlen($name) > 60) {
            $errors['name'] = 'Add a name of up to 60 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Use a full email address, like name@example.com.';
        }
        $errors += self::passwordErrors($password);
        return $this->storage->locked(self::USERS, function () use ($name, $email, $password, $errors, $first): array {
            $users = $this->users();
            if (in_array($email, array_column($users, 'email'), true)) {
                $errors['email'] = 'Someone already uses this email.';
            }
            if ($first && $users) {
                $errors['key'] = 'Setup is already done.';
            }
            if ($errors) {
                return ['user' => null, 'errors' => $errors];
            }
            $user = ['id' => bin2hex(random_bytes(8)), 'name' => $name, 'email' => $email, 'hash' => password_hash($password, PASSWORD_DEFAULT)];
            $this->storage->write(self::USERS, [...$users, $user]);
            return ['user' => $user, 'errors' => []];
        });
    }

    /** @return array{user:?array,errors:array<string,string>} */
    public function changePassword(array $user, string $current, string $new): array
    {
        $errors = password_verify($current, $user['hash']) ? [] : ['current' => 'This isn’t your current password.'];
        $errors += self::passwordErrors($new);
        if ($errors) {
            return ['user' => null, 'errors' => $errors];
        }
        $user['hash'] = password_hash($new, PASSWORD_DEFAULT);
        $this->storage->locked(self::USERS, fn () => $this->storage->write(
            self::USERS,
            array_map(static fn (array $u): array => $u['id'] === $user['id'] ? $user : $u, $this->users())
        ));
        return ['user' => $user, 'errors' => []];
    }

    public function remove(string $id): void
    {
        $this->storage->locked(self::USERS, fn () => $this->storage->write(
            self::USERS,
            array_values(array_filter($this->users(), static fn (array $u): bool => $u['id'] !== $id))
        ));
    }

    private static function passwordErrors(string $password): array
    {
        return match (true) {
            mb_strlen($password) < self::MIN_PASSWORD => ['password' => 'Use at least ' . self::MIN_PASSWORD . ' characters.'],
            strlen($password) > 72 => ['password' => 'Use 72 characters or fewer.'],
            default => [],
        };
    }

    private static function normal(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** Changes with the password, which ends every other session. */
    private static function mark(array $user): string
    {
        return hash('sha256', $user['id'] . $user['hash']);
    }

    private function accountKey(string $email, string $ip): string
    {
        return hash('sha256', self::normal($email) . '|' . $ip);
    }
}
