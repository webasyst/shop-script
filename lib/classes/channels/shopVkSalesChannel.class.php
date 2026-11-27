<?php
/**
 * Implements sales channel type 'vk:<id>'
 * VK messenger storefront
 */
class shopVkSalesChannel extends shopTelegramSalesChannel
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

        return $view->fetch('file:templates/actions/channels/vk_channel.include.html');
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
        // return 'https://vk.ru/app1234567#'.$payload;
        return 'https://app.shop-script.ru/s/'.$channel['wa_channel_id'].'/?startapp='.$payload;
    }
}
