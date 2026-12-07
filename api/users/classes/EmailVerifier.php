<?php
/**
 * EmailVerifier
 * Creates one-time email verification links, sends them,
 * and checks them when the student clicks "Verify my email".
 */
class EmailVerifier
{
    /** How long a verification link stays valid, in seconds (24 hours). */
    private const LINK_LIFETIME = 86400;

    /** Who the verification email comes from. */
    private const FROM_ADDRESS = 'Native Tweet <no-reply@etowndb.com>';

    /** @var string Base URL of the site, e.g. https://nativetweet.etowndb.com */
    private $baseUrl;

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Creates a fresh verification link for a user (replacing any old one)
     * and emails it. Returns true if the email was handed off for sending.
     */
    public function sendVerification(int $userId, string $email): bool
    {
        $token = bin2hex(random_bytes(32));

        // Only one active link per user
        WFDatabase::executeSQL(
            "DELETE FROM email_verifications WHERE userid = :userid",
            [':userid' => $userId]
        );

        WFDatabase::executeSQL(
            "INSERT INTO email_verifications (userid, token_hash, expires_at)
             VALUES (:userid, :hash, :expires)",
            [
                ':userid'  => $userId,
                ':hash'    => $this->hashToken($token),
                ':expires' => date('Y-m-d H:i:s', time() + self::LINK_LIFETIME),
            ]
        );

        return $this->sendEmail($email, $this->buildLink($token));
    }

    /**
     * Checks a token from a verification link. If it's valid, marks the
     * user verified and deletes the link so it only works once.
     */
    public function verify(string $token): bool
    {
        $rows = WFDatabase::getDataFromSQL(
            "SELECT userid FROM email_verifications
             WHERE token_hash = :hash AND expires_at > :now
             LIMIT 1",
            [':hash' => $this->hashToken($token), ':now' => date('Y-m-d H:i:s')]
        );

        if (count($rows) === 0) {
            return false;
        }

        $userId = (int)$rows[0]['userid'];

        WFDatabase::executeSQL(
            "UPDATE users SET email_verified = 1 WHERE userid = :userid",
            [':userid' => $userId]
        );
        WFDatabase::executeSQL(
            "DELETE FROM email_verifications WHERE userid = :userid",
            [':userid' => $userId]
        );

        return true;
    }

    private function buildLink(string $token): string
    {
        return $this->baseUrl . "/web/verify.php?token=" . urlencode($token);
    }

    private function sendEmail(string $to, string $link): bool
    {
        $subject = "Verify your Native Tweet account";
        $body = "Hi!\r\n\r\n"
              . "Click this link to verify your Native Tweet account:\r\n"
              . $link . "\r\n\r\n"
              . "This link expires in 24 hours. If you didn't sign up, ignore this email.";
        $headers = "From: " . self::FROM_ADDRESS . "\r\n"
                 . "Content-Type: text/plain; charset=UTF-8\r\n";

        return mail($to, $subject, $body, $headers);
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}