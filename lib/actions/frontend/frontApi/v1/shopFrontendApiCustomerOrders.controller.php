<?php

class shopFrontendApiCustomerOrdersController extends shopFrontApiAuthController
{
    const ORDERS_LIMIT = 1000;

    public function get()
    {
        $customer_token = $this->getCustomerToken();
        $offset = waRequest::request('offset', 0, waRequest::TYPE_INT);
        $limit = waRequest::request('limit', 100, waRequest::TYPE_INT);

        $contact_id = (new shopCustomerTokenModel())->getAuthorizedContactId($customer_token);
        if (!$contact_id) {
            throw new waAPIException('invalid_customer_token', _w('Invalid customer token.'), 400);
        } elseif ($offset < 0) {
            throw new waAPIException('invalid_param', _w('An “offset” parameter value must be greater than or equal to zero.'), 400);
        } elseif ($limit < 0) {
            throw new waAPIException('invalid_param', _w('A “limit” parameter value must be greater than or equal to zero.'), 400);
        } elseif ($limit > self::ORDERS_LIMIT) {
            throw new waAPIException('invalid_param', sprintf_wp('A “limit” parameter value must not exceed %s.', self::ORDERS_LIMIT), 400);
        }

        $order_model = new shopOrderModel();
        $where = 'contact_id = ? AND state_id <> ?';

        $count = (int) $order_model
            ->select('COUNT(*)')
            ->where($where, $contact_id, 'deleted')
            ->fetchField();

        $orders = $order_model
            ->where($where, $contact_id, 'deleted')
            ->order('id DESC')
            ->limit($offset.', '.$limit)
            ->fetchAll('id');

        if ($orders) {
            $items_model = new shopOrderItemsModel();
            foreach ($orders as &$order) {
                $order['items'] = $items_model->getItems($order['id']);
            }
            unset($order);

            $params_model = new shopOrderParamsModel();
            foreach ($params_model->get(array_keys($orders)) as $order_id => $params) {
                $orders[$order_id]['params'] = $params;
            }
        }

        $result = [];
        $formatter = new shopFrontApiOrderFormatter();
        foreach ($orders as $order) {
            if (!isset($order['items'])) {
                $order['items'] = [];
            }
            $order['id_str'] = shopHelper::encodeOrderId($order['id']);
            $result[] = $formatter->format($order);
        }

        wa()->getResponse()->addHeader('Cache-Control', 'no-store');

        $this->response = [
            'count'  => $count,
            'offset' => $offset,
            'limit'  => $limit,
            'orders' => $result,
        ];
    }
}
