<?php

class shopFrontendApiCustomerAffiliateController extends shopFrontApiAuthController
{
    public function get()
    {
        $customer_token = $this->getCustomerToken();
        $contact_id = (new shopCustomerTokenModel())->getAuthorizedContactId($customer_token);
        if (!$contact_id) {
            throw new waAPIException('invalid_customer_token', _w('Invalid customer token.'), 400);
        }

        wa()->getResponse()->addHeader('Cache-Control', 'no-store');

        if (!shopAffiliate::isEnabled()) {
            $this->response = [
                'count'        => 0,
                'transactions' => [],
            ];
            return;
        }

        $transactions = (new shopAffiliateTransactionModel())->getByContact($contact_id);
        $result = [];
        foreach ($transactions as $transaction) {
            $result[] = $this->formatTransaction($transaction);
        }

        $this->response = [
            'count'        => count($result),
            'transactions' => $result,
        ];
    }

    protected function formatTransaction(array $transaction): array
    {
        $order_id = !empty($transaction['order_id']) ? (int) $transaction['order_id'] : null;
        $comment = trim((string) ifset($transaction, 'comment', ''));

        return [
            'id'              => (int) $transaction['id'],
            'create_datetime' => (string) $transaction['create_datetime'],
            'order_id'        => $order_id,
            'order_id_encoded' => $order_id ? shopHelper::encodeOrderId($order_id) : null,
            'amount'          => (float) $transaction['amount'],
            'balance'         => (float) $transaction['balance'],
            'type'            => (string) $transaction['type'],
            'comment'         => $comment === '' ? null : $comment,
        ];
    }
}
