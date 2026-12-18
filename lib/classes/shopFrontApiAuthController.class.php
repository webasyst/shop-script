<?php

abstract class shopFrontApiAuthController extends shopFrontApiJsonController
{
    protected function detectType(string $source): ?string
    {
        if ((new waEmailValidator())->isValid($source)) {
            return 'email';
        }
        if ((new waPhoneNumberValidator())->isValid($source)) {
            return 'phone';
        }

        return null;
    }

    protected function getVerificationChannel(string $type): ?waVerificationChannel
    {
        $channel_type = $type === 'phone' ? waVerificationChannelModel::TYPE_SMS : waVerificationChannelModel::TYPE_EMAIL;

        $channel = waDomainAuthConfig::factory()->getVerificationChannelInstance($channel_type);

        return $channel->exists() ? $channel : null;
    }

    protected function normalizeSource(string $source, string $type): string
    {
        if ($type === 'phone') {
            $phone = waContactPhoneField::cleanPhoneNumber($source);
            $transformed = waDomainAuthConfig::factory()->transformPhone($phone);

            return ifempty($transformed, 'phone', $phone);
        }

        return mb_strtolower($source);
    }
}
