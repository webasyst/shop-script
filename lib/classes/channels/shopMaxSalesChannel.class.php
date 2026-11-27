<?php
/**
 * Implements sales channel type 'max:<id>'
 * MAX messenger storefront.
 */
class shopMaxSalesChannel extends shopTelegramSalesChannel
{
    protected function getFormFieldsConfig($values = []): array
    {
        return parent::getFormFieldsConfig($values);
    }

    public function getFormHtml(array $channel): string
    {
        $view = wa('shop')->getView();

        $view->assign([
            'is_waid' => $this->isWaid(),
            'channel' => $channel,
            'form_fields' => $this->getFormFields($channel),
        ]);

        return $view->fetch('file:templates/actions/channels/max_channel.include.html');
    }

    protected function buildProductDeepLink(array $channel, int $product_id): string
    {
        if (empty($channel['wa_channel_id'])) {
            return '';
        }
        $payload = $this->encodeDeeplinkPayload([
            'redirect' => [
                'storefront' => $channel['wa_channel_id'],
                'productId'  => $product_id,
            ],
        ]);
        if (!$payload) {
            return '';
        }
        $bot_username = 'id7706505623_1_bot';
        if (!empty($channel['params']['bot_token']) && !empty($channel['params']['bot_username'])) {
            $bot_username = $channel['params']['bot_username'];
        }
        return 'https://max.ru/'.$bot_username.'?startapp='.$payload;
    }
}
