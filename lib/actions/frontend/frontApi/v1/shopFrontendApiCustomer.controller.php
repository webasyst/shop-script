<?php

class shopFrontendApiCustomerController extends shopFrontApiAuthController
{
    protected $address_fields = ['country', 'region', 'city', 'zip', 'street'];

    public function get()
    {
        $contact = $this->getAuthorizedContact();
        $this->response = $this->format($contact);
    }

    public function post()
    {
        $post = waRequest::post();
        $contact = $this->getAuthorizedContact();

        if (!empty($post)) {
            $data = [];
            $is_company_changed = false;
            foreach (['name', 'firstname', 'lastname', 'company', 'email', 'phone'] as $field) {
                if (array_key_exists($field, $post)) {
                    if ($post[$field] === null) {
                        $value = '';
                    } elseif (is_scalar($post[$field])) {
                        $value = trim((string) $post[$field]);
                    } else {
                        throw new waAPIException('invalid_param', sprintf_wp('Incorrect value of the “%s” parameter.', $field), 400);
                    }
                    if (in_array($field, ['email', 'phone'], true)) {
                        $current = $contact->get($field, 'default');
                        if (!is_array($current)) {
                            if ($field === 'email' && mb_strtolower(trim((string) $current)) === mb_strtolower($value)) {
                                continue;
                            }
                            if ($field === 'phone' && waContactPhoneField::isPhoneEquals($value, (string) $current)) {
                                continue;
                            }
                        }
                    } else {
                        $current = $contact->get($field);
                        if (!is_array($current) && trim((string) $current) === $value) {
                            continue;
                        }
                    }
                    $data[$field] = $value;
                }
            }
            if (isset($post['is_company'])) {
                if (!is_scalar($post['is_company'])) {
                    throw new waAPIException('invalid_param', sprintf_wp('Incorrect value of the “%s” parameter.', 'is_company'), 400);
                }
                $is_company = in_array((string) $post['is_company'], ['', '0', 'false']) ? 0 : 1;
                $old_is_company = (int)$contact->get('is_company');
                $is_company_changed = $old_is_company !== $is_company;
                if ($is_company_changed) {
                    (new waContactModel())->updateById($contact->getId(), [
                        'is_company' => $is_company,
                    ]);
                    $contact->removeCache();
                }
            }

            $errors = $data ? $contact->save($data, true) : 0;
            if ($errors) {
                if ($is_company_changed) {
                    (new waContactModel())->updateById($contact->getId(), [
                        'is_company' => $old_is_company,
                    ]);
                    $contact->removeCache();
                }
                throw new waAPIException('data_invalid', _w('Please correct errors in the data.'), 400, ['errors' => $errors]);
            }
        }

        $this->response = $this->format($contact);
    }

    public function format(waContact $contact): array
    {
        $customer = (new shopCustomerModel())->getById($contact->getId());
        $id_code = $customer ? ifset($customer, 'id_code', null) : null;

        $shipping_addresses = $this->formatAddresses($contact->get('address.shipping'));
        if (!$shipping_addresses) {
            $shipping_addresses = $this->formatAddresses($contact->get('address'));
        }

        $billing_addresses = $this->formatAddresses($contact->get('address.billing'));
        if (!$billing_addresses) {
            $billing_addresses = $shipping_addresses;
        }

        $result = [
            'contact_id'         => $contact->getId(),
            'id_code'            => $id_code,
            'affiliate_bonus'    => $customer ? (float) ifset($customer, 'affiliate_bonus', 0) : 0,
            'is_company'         => (bool) $contact->get('is_company'),
            'name'               => (string) $contact->get('name'),
            'firstname'          => $this->formatNullableString($contact->get('firstname')),
            'lastname'           => $this->formatNullableString($contact->get('lastname')),
            'company'            => $this->formatNullableString($contact->get('company')),
            'email'              => $this->formatNullableString($contact->get('email', 'default')),
            'phone'              => $this->formatNullableString($contact->get('phone', 'default')),
            'shipping_addresses' => $shipping_addresses,
            'billing_addresses'  => $billing_addresses,
        ];
        if (!shopAffiliate::isEnabled()) {
            unset($result['affiliate_bonus']);
        }

        return $result;
    }

    protected function getAuthorizedContact(): waContact
    {
        $customer_token = $this->getCustomerToken();

        $model = new shopCustomerTokenModel();
        $contact_id = $model->getAuthorizedContactId($customer_token);
        if (!$contact_id) {
            throw new waAPIException('invalid_customer_token', _w('Invalid customer token.'), 400);
        }

        $contact = new waContact($contact_id);
        if (!$contact->exists()) {
            $model->deleteById($customer_token);
            throw new waAPIException('invalid_customer_token', _w('Invalid customer token.'), 400);
        }

        return $contact;
    }

    protected function formatAddresses($addresses): array
    {
        $result = [];
        foreach ((array) $addresses as $address) {
            $data = (array)ifset($address, 'data', []);
            $row = [];
            $has_value = false;
            foreach ($this->address_fields as $field) {
                $row[$field] = (string)ifset($data, $field, '');
                if ($row[$field] !== '') {
                    $has_value = true;
                }
            }
            if ($has_value) {
                $result[] = $row;
            }
        }

        return $result;
    }

    protected function formatNullableString($value): ?string
    {
        if (is_array($value)) {
            $value = ifset($value, 0, 'value', '');
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
