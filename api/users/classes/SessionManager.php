<?php
/**
 * SessionManager
 * Handles login session tokens: creating them, reading them from
 * requests, checking them, and revoking them on logout.
 */
class SessionManager
{
    /** How long a token stays valid, in seconds (24 hours). */
    private const TOKEN_LIFETIME = 86400;

    /**
     * Creates a new token for a user, stores its hash, and returns
     * the raw token (the only time the raw token exists).
     */
    public function createToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32)); // 64 random hex characters

        WFDatabase::executeSQL(
            "INSERT INTO user_sessions (userid, token_hash, created_at, expires_at)
             VALUES (:userid, :hash, :created, :expires)",
            [
                ':userid'  => $userId,
                ':hash'    => $this->hashToken($token),
                ':created' => date('Y-m-d H:i:s'),
                ':expires' => date('Y-m-d H:i:s', time() + self::TOKEN_LIFETIME),
            ]
        );

        return $token;
    }

    /**
     * Reads the token from the "Authorization: Bearer xxx" header.
     * Checks every place different servers (Apache, LiteSpeed) put it.
     */
    public function getBearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if ($header === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strcasecmp($name, 'Authorization') === 0) {
                    $header = $value;
                    break;
                }
            }
        }

        if (preg_match('/^Bearer\s+(\S+)$/i', trim($header), $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * Returns the userid that owns a valid token, or null if the token
     * is unknown, expired, or revoked.
     */
    public function getUserIdFromToken(string $token): ?int
    {
        $rows = WFDatabase::getDataFromSQL(
            "SELECT userid FROM user_sessions
             WHERE token_hash = :hash AND revoked_at IS NULL AND expires_at > :now
             LIMIT 1",
            [':hash' => $this->hashToken($token), ':now' => date('Y-m-d H:i:s')]
        );

        return count($rows) > 0 ? (int)$rows[0]['userid'] : null;
    }

    /**
     * Use at the top of any endpoint that needs a logged-in user.
     * Returns the user's id, or stops the request with a 401.
     */
    public function requireAuth(): int
    {
        $token = $this->getBearerToken();
        if ($token === null) {
            sendJson(401, ['success' => false, 'message' => 'Not logged in.']);
        }

        $userId = $this->getUserIdFromToken($token);
        if ($userId === null) {
            sendJson(401, ['success' => false, 'message' => 'Session expired or invalid.']);
        }

        return $userId;
    }

    /** Marks a token as revoked so it can't be used again (logout). */
    public function revokeToken(string $token): void
    {
        WFDatabase::executeSQL(
            "UPDATE user_sessions SET revoked_at = :now
             WHERE token_hash = :hash AND revoked_at IS NULL",
            [':now' => date('Y-m-d H:i:s'), ':hash' => $this->hashToken($token)]
        );
    }

    /** One place that decides how tokens are hashed. */
    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}