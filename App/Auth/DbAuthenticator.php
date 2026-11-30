<?php

namespace App\Auth;

use App\Models\User;
use Exception;
use Framework\Auth\SessionAuthenticator;
use Framework\Core\IIdentity;

/**
 * Class DbAuthenticator
 * Authenticates users against the database using hashed passwords.
 *
 * @package App\Auth
 */
class DbAuthenticator extends SessionAuthenticator
{
    /**
     * Verifies user credentials against the users table.
     *
     * @param string $username User email address.
     * @param string $password Plain-text password from login form.
     * @return IIdentity|null Returns User identity on success, null otherwise.
     * @throws Exception If database lookup fails.
     */
    protected function authenticate(string $username, string $password): ?IIdentity
    {
        $email = trim($username);
        $users = User::getAll('email = ?', [$email]);

        if (empty($users)) {
            return null;
        }

        /** @var User $user */
        $user = $users[0];

        if (password_verify($password, $user->getPassword())) {
            return $user;
        }

        return null;
    }
}
