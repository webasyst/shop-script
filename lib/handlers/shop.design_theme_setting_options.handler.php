<?php

class shopShopDesign_theme_setting_optionsHandler extends waEventHandler
{
    public function execute(&$params)
    {
        $sources = ifset($params, 'sources', null);
        if (!$sources || !is_array($sources)) return [];

        $route = ifset($params, 'route', []);
        $storefront = preg_replace('@^https?://@', '', (string)ifset($route['_url']));

        $result = [];
        if (in_array('promos', $sources)) {
            $list_params = [
                'status'        => shopPromoModel::STATUS_ACTIVE,
                'ignore_paused' => true,
                'rule_type'     => 'banner',
            ];
            if ($storefront) {
                $list_params['storefront'] = $storefront;
            }
            $promo_model = new shopPromoModel();
            $result['promos'] = array_map(function ($item) {
                return [
                    'name' => $item['name'],
                    'value' => $item['id'],
                ];
            }, $promo_model->getList($list_params));
        }

        if (in_array('product_sets', $sources)) {
            $set_model = new shopSetModel();
            $result['product_sets'] = array_map(function ($item) {
                return [
                    'name' => $item['name'].' ('.$item['id'].')',
                    'value' => $item['id'],
                ];
            }, $set_model->getAll());
        }

        return $result;
    }
}
