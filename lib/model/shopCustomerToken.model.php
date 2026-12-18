<?php

class shopCustomerTokenModel extends waModel
{
    protected $table = 'shop_customer_token';
    protected $id = 'token';

    /**
     * Delete customer tokens whose expiration date has passed.
     *
     * @return bool
     */
    public function deleteExpired(): bool
    {
        return $this->exec(
            "DELETE FROM {$this->table} WHERE expire_datetime < s:now",
            ['now' => date('Y-m-d H:i:s')]
        );
    }

    /**
     * Return the contact ID bound to a non-expired token, or NULL if the token is not authorized.
     *
     * @param string $token
     * @return int|null
     * @throws waDbException
     */
    public function getAuthorizedContactId(string $token): ?int
    {
        $row = $this->query("
            SELECT t.contact_id, t.fingerprint, c.password
            FROM {$this->table} t
            JOIN wa_contact c ON c.id = t.contact_id
            WHERE t.token = s:token AND t.expire_datetime >= s:now
        ", [
            'token' => $token,
            'now'   => date('Y-m-d H:i:s'),
        ])->fetchAssoc();

        if ($row && hash_equals((string) $row['fingerprint'], hash('sha256', (string) $row['password']))) {
            return (int) $row['contact_id'];
        }

        return null;
    }
}
