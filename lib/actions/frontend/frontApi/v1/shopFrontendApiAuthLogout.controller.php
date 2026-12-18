<?php

class shopFrontendApiAuthLogoutController extends shopFrontApiJsonController
{
    public function post()
    {
        $customer_token = $this->getCustomerToken();

        (new shopCustomerTokenModel())->deleteById($customer_token);

        $this->response = [
            'status' => 'ok',
        ];
    }
}
