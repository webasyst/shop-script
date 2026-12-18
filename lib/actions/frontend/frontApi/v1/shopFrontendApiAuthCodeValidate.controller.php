<?php

class shopFrontendApiAuthCodeValidateController extends shopFrontApiAuthController
{
    const CUSTOMER_TOKEN_TTL = 2592000; // 30d

    public function post()
    {
        $code = waRequest::post('code', '', waRequest::TYPE_STRING_TRIM);
        $source = waRequest::post('source', '', waRequest::TYPE_STRING_TRIM);
        $customer_token = $this->getCustomerToken();

        if ($source === '') {
            throw new waAPIException('required_param', sprintf_wp('Missing required parameter: %s.', 'source'), 400);
        } elseif ($code === '') {
            throw new waAPIException('required_param', sprintf_wp('Missing required parameter: %s.', 'code'), 400);
        }

        $type = $this->detectType($source);
        if (!$type) {
            throw new waAPIException('invalid_source', _w('Incorrect data specified to send a code'), 400);
        }

        $channel = $this->getVerificationChannel($type);
        if (!$channel) {
            throw new waAPIException('channel_not_configured', _w('Code sending is not configured'), 503);
        }

        $normalized_source = $this->normalizeSource($source, $type);

        $vca = new waVerificationChannelAssetsModel();
        $asset = $vca->getByField([
            'channel_id' => $channel->getId(),
            'address'    => $normalized_source,
            'contact_id' => 0,
            'name'       => waVerificationChannelAssetsModel::NAME_CONFIRMATION_CODE,
        ]);
        if (!$asset) {
            throw new waAPIException('invalid_code', _w('Incorrect or expired verification code.'), 400);
        }

        $result = $channel->validateConfirmationCode($code, [
            'recipient'   => $normalized_source,
            'asset_id'    => (int) $asset['id'],
            'check_tries' => [
                'count' => waDomainAuthConfig::factory()->getVerifyCodeTriesCount(),
                'clean' => true,
            ],
        ]);

        if (!$result['status']) {
            if (ifset($result, 'details', 'error', null) === waVerificationChannel::VERIFY_ERROR_OUT_OF_TRIES) {
                throw new waAPIException(
                    'too_many_attempts',
                    _w('You have run out of available attempts. Please request a new code.'),
                    429
                );
            }
            throw new waAPIException('invalid_code', _w('Incorrect or expired verification code.'), 400);
        }

        $contact_id = $this->findContactId($source, $type);
        if (!$contact_id) {
            $contact_id = $this->createContact($source, $type);
            if (!$contact_id) {
                throw new waAPIException('server_error', _w('Unable to create customer profile.'), 400);
            }
        }

        $current_token = $this->bindCustomerToken($customer_token, $contact_id);

        $this->response = [
            'status'         => 'ok',
            'customer_token' => $current_token,
        ];
    }

    protected function bindCustomerToken(string $customer_token, int $contact_id): string
    {
        $now = date('Y-m-d H:i:s');
        $routing_url = wa()->getRouting()->getRootUrl();
        $storefront = wa()->getConfig()->getDomain() . ($routing_url ? '/'.$routing_url : '');
        $contact = new waContact($contact_id);
        $data = [
            'contact_id'        => $contact_id,
            'fingerprint'       => hash('sha256', (string) $contact['password']),
            'storefront'        => $storefront,
            'last_use_datetime' => $now,
            'expire_datetime'   => date('Y-m-d H:i:s', time() + self::CUSTOMER_TOKEN_TTL),
            'ip'                => waRequest::getIp(),
            'user_agent'        => mb_substr((string) waRequest::getUserAgent(), 0, 255),
        ];

        $model = new shopCustomerTokenModel();
        $model->deleteExpired();
        $existing = $model->getById($customer_token);

        if (!$existing) {
            $model->insert(['token' => $customer_token, 'create_datetime' => $now] + $data);
            return $customer_token;
        }

        if ((int) $existing['contact_id'] === $contact_id) {
            $model->updateById($customer_token, $data);
            return $customer_token;
        }

        $new_token = self::generateToken();
        $model->deleteById($customer_token);
        $model->insert(['token' => $new_token, 'create_datetime' => $now] + $data);

        return $new_token;
    }

    protected function createContact(string $source, string $type): ?int
    {
        $contact = new waContact();
        $contact[$type] = $source;
        $contact['name'] = $source;
        $errors = $contact->save();
        if ($errors) {
            waLog::log('Unable to create contact on auth code validation: '.json_encode($errors), 'shop/api_auth.log');
            return null;
        }

        return $contact->getId();
    }

    protected function findContactId(string $source, string $type): ?int
    {
        if ($type === 'email') {
            $collection = new waContactsCollection('search/email='.str_replace('&', '\\&', mb_strtolower($source)));
        } else {
            $collection = new waContactsCollection(
                'search/phone='.$source,
                ['transform_phone_prefix' => 'current_domain']
            );
        }

        $contacts = $collection->getContacts('id', 0, 1);
        $contact = reset($contacts);

        return $contact ? (int) key($contacts) : null;
    }
}
