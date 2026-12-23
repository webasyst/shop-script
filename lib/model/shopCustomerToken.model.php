<?php

class shopCustomerTokenModel extends waModel
{
    const TOKEN_TTL = 2592000; // 30d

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
     * Bind a customer token to a contact. Rotate the token if it already belongs to another contact.
     *
     * @param string $token
     * @param int $contact_id
     * @return string
     * @throws waException
     */
    public function bindToContact(string $token, int $contact_id): string
    {
        $now = date('Y-m-d H:i:s');
        $routing_url = wa()->getRouting()->getRootUrl();
        $storefront = wa()->getConfig()->getDomain().($routing_url ? '/'.$routing_url : '');
        $contact = new waContact($contact_id);
        $data = [
            'contact_id'        => $contact_id,
            'fingerprint'       => hash('sha256', (string) $contact['password']),
            'storefront'        => $storefront,
            'last_use_datetime' => $now,
            'expire_datetime'   => date('Y-m-d H:i:s', time() + self::TOKEN_TTL),
            'ip'                => waRequest::getIp(),
            'user_agent'        => mb_substr((string) waRequest::getUserAgent(), 0, 255),
        ];

        $this->deleteExpired();
        $existing = $this->getById($token);

        if (!$existing) {
            $this->insert(['token' => $token, 'create_datetime' => $now] + $data);
            return $token;
        }

        if ((int) $existing['contact_id'] === $contact_id) {
            $this->updateById($token, $data);
            return $token;
        }

        $new_token = shopApiCart::generateToken();
        $this->deleteById($token);
        $this->insert(['token' => $new_token, 'create_datetime' => $now] + $data);

        return $new_token;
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
