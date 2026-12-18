<?php

class shopFrontendApiAuthCodeSendController extends shopFrontApiAuthController
{
    const RETRY_AFTER_TTL = 3600;       // промежуток (в секундах) на который распространяются ограничения
    const SEND_COOLDOWN_SECONDS = 60;   // пауза между отправками на один source
    const SEND_LIMIT_PER_HOUR = 5;      // максимум отправок на source
    const SEND_LIMIT_PER_HOUR_IP = 20;  // максимум на IP

    public function post()
    {
        $source = waRequest::post('source', '', waRequest::TYPE_STRING_TRIM);

        if ($source === '') {
            throw new waAPIException('required_param', sprintf_wp('Missing required parameter: %s.', 'source'), 400);
        }

        $type = $this->detectType($source);
        if (!$type) {
            throw new waAPIException('invalid_source', _w('Incorrect data specified to send a code'), 400);
        }

        if (wa()->getSetting('headless_api_antispam_enabled', false, 'shop')) {
            $this->checkAntispamHash(function ($api_key, $cart_key) use ($source) {
                return $api_key.$cart_key.$source;
            });
        }

        $channel = $this->getVerificationChannel($type);
        if (!$channel) {
            throw new waAPIException('channel_not_configured', _w('Code sending is not configured'), 503);
        }

        $sent = false;
        $normalized_source = $this->normalizeSource($source, $type);
        $hash = hash('sha256', $type.':'.$normalized_source);
        $this->reserveSendLimits($hash);

        try {
            $auth_config = waDomainAuthConfig::factory();
            $sent = $channel->sendConfirmationCodeMessage($normalized_source, [
                'site_url'  => $auth_config->getSiteUrl(),
                'site_name' => $auth_config->getSiteName(),
            ]);
        } catch (Exception $exception) {
            waLog::log($exception->getMessage(), 'shop/api_auth.log');
        }

        if (!$sent) {
            waLog::log('Unable to send auth code to '.$type, 'shop/api_auth.log');
            throw new waAPIException(
                'send_failed',
                _w('Unable to send the verification code. Please try again later.'),
                503
            );
        }

        $this->response = [
            'status' => 'ok',
        ];
    }

    protected function tooManyRequests(int $retry_after = self::RETRY_AFTER_TTL): void
    {
        wa()->getResponse()->addHeader('Retry-After', (string) $retry_after);
        throw new waAPIException(
            'too_many_requests',
            _w('Too many requests. Please try again later.'),
            429
        );
    }

    /**
     * @param string $name
     * @param callable $callback
     * @return mixed
     */
    protected function withLock(string $name, callable $callback)
    {
        $model = new waModel();
        $lock_name = 'shop_auth_send_'.substr(hash('sha256', $name), 0, 40);

        $locked = (int) $model->query('SELECT GET_LOCK(?, 3)', [$lock_name])->fetchField();
        if ($locked !== 1) {
            $this->tooManyRequests(1);
        }

        try {
            return $callback();
        } finally {
            try {
                $model->query('SELECT RELEASE_LOCK(?)', [$lock_name]);
            } catch (Exception $e) {
                waLog::log('Unable to release rate-limit lock: '.$e->getMessage(), 'shop/api_auth.log');
            }
        }
    }

    protected function reserveSendLimits(string $hash): void
    {
        $ip = (string) waRequest::getIp();
        if ($ip !== '') {
            $ip_hash = hash('sha256', $ip);
            $this->withLock('ip:'.$ip_hash, function () use ($ip_hash) {
                $ip_key = 'api/auth_code_send_ip/'.substr($ip_hash, 0, 2).'/'.substr($ip_hash, 2, 2).'/'.$ip_hash;
                $state = $this->readSlideWindow($ip_key);
                if ($state['count'] >= self::SEND_LIMIT_PER_HOUR_IP) {
                    $this->tooManyRequests($this->getWindowRetryAfter($state));
                }
                $this->hitSlideWindow($ip_key, $state);
            });
        }

        $this->withLock('source:'.$hash, function () use ($hash) {
            $cooldown = new waVarExportCache('api/auth_code_send/'.substr($hash, 0, 2).'/'.substr($hash, 2, 2).'/'.$hash, self::SEND_COOLDOWN_SECONDS, 'shop');
            if ($cooldown->isCached()) {
                $this->tooManyRequests(self::SEND_COOLDOWN_SECONDS);
            }

            $source_key = 'api/auth_code_send_count/'.substr($hash, 0, 2).'/'.substr($hash, 2, 2).'/'.$hash;
            $state = $this->readSlideWindow($source_key);
            if ($state['count'] >= self::SEND_LIMIT_PER_HOUR) {
                $this->tooManyRequests($this->getWindowRetryAfter($state));
            }

            $cooldown->set(time());
            $this->hitSlideWindow($source_key, $state);
        });
    }

    protected function readSlideWindow(string $key): array
    {
        $now = time();
        $cache = new waVarExportCache($key, self::RETRY_AFTER_TTL + self::SEND_COOLDOWN_SECONDS, 'shop');
        $state = $cache->get();

        if (!is_array($state) || !isset($state['count'], $state['reset_at']) || (int) $state['reset_at'] <= $now) {
            return [
                'count' => 0,
                'reset_at' => $now + self::RETRY_AFTER_TTL
            ];
        }

        return [
            'count' => (int) $state['count'],
            'reset_at' => (int) $state['reset_at']
        ];
    }

    protected function hitSlideWindow(string $key, array $state): void
    {
        $state['count']++;
        $cache = new waVarExportCache($key, self::RETRY_AFTER_TTL + self::SEND_COOLDOWN_SECONDS, 'shop');
        $cache->set($state);
    }

    protected function getWindowRetryAfter(array $state): int
    {
        return max(1, (int) $state['reset_at'] - time());
    }
}
