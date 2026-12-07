<?php
/**
 * UserValidator
 * All the rules a new account has to pass before it's created:
 * an @etown.edu email, a long enough password, and an email
 * that isn't already registered.
 */
class UserValidator
{
    private const REQUIRED_DOMAIN = '@etown.edu';
    private const MIN_PASSWORD_LENGTH = 8;

    /** True only for a real email address ending in @etown.edu. */
    public function isValidEtownEmail(string $email): bool
    {
        $email = trim($email);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $domainLength = strlen(self::REQUIRED_DOMAIN);
        return substr(strtolower($email), -$domainLength) === self::REQUIRED_DOMAIN;
    }

    /** True if the password is at least 8 characters. */
    public function isValidPassword(string $password): bool
    {
        return strlen($password) >= self::MIN_PASSWORD_LENGTH;
    }

    /** True if an account with this email already exists. */
    public function emailExists(string $email): bool
    {
        $rows = WFDatabase::getDataFromSQL(
            'SELECT userid FROM users WHERE email = :email LIMIT 1',
            [':email' => trim($email)]
        );
        return count($rows) > 0;
    }

    /**
     * Runs every registration rule in order and returns the first
     * error message, or null if everything passes.
     */
    public function validateRegistration(string $email, string $password): ?string
    {
        if (trim($email) === '' || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            return 'A valid email address is required.';
        }
        if (!$this->isValidEtownEmail($email)) {
            return 'Only @etown.edu emails can register.';
        }
        if (!$this->isValidPassword($password)) {
            return 'Password must be at least ' . self::MIN_PASSWORD_LENGTH . ' characters long.';
        }
        if ($this->emailExists($email)) {
            return 'That email address is already registered.';
        }
        return null;
    }
}