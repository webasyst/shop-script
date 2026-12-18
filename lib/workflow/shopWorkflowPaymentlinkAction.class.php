<?php

class shopWorkflowPaymentlinkAction extends shopWorkflowAction
{
    public function __construct($id, waWorkflow $workflow, $options = [])
    {
        parent::__construct($id, $workflow, $options);
        $this->options['html'] = true;
    }

    public function execute($params = null)
    {
        $order = $this->order_model->getOrder($params);
        if (!$order) {
            return false;
        } elseif (!empty($order['paid_date'])) {
            return ['text' => '<span style="color:red">'._w('Order is already paid').'</span>'];
        } elseif (!$this->getWorkflow()->getStateById($order['state_id'])->paymentAllowed()) {
            return ['text' => '<span style="color:red">'._w('Payment is not allowed for this order state').'</span>'];
        }

        $contact   = new waContact($order['contact_id']);
        $transport = waRequest::post('transport');
        $from      = waRequest::post('sender', $transport == 'email'
            ? $this->getConfig()->getGeneralSettings('email')
            : null, 'string');

        if ($transport !== 'email' && $transport !== 'sms') {
            return ['text' => '<span style="color:red">'._w('Unknown transport').'</span>'];
        }

        $field = $transport === 'email' ? 'body' : 'text';
        $notification = [];
        $notifications = (new shopNotificationModel())->getByEvent('order.'.$this->getId(), true);
        foreach ($notifications as $_n) {
            if ($_n['transport'] == $transport) {
                $notification = $_n;
                break;
            }
        }

        if (!$notification || trim((string) ifset($notification, $field, '')) === '') {
            return ['text' => '<span style="color:red">'._w('Sending failed. No templates exist.').'</span>'];
        }

        $payment_url = $this->getPaymentUrl($order);
        $body = $this->renderNotificationTemplate($notification, $field, $order, $contact, $payment_url);

        if ($transport === 'email') {
            $email = $contact->get('email', 'default');
            if (!$email) {
                return ['text' => '<span style="color:red">'._w('Customer email is not specified').'</span>'];
            }

            $subject = trim((string) ifset($notification, 'subject', '')) !== ''
                ? $this->renderNotificationTemplate($notification, 'subject', $order, $contact, $payment_url)
                : sprintf(_w('Order %s'), shopHelper::encodeOrderId($order['id']));

            $from_name = '';
            $config = wa('shop')->getConfig();
            if ($this->getOption('sender_name') == 'route_params') {
                $order_params = $this->order_params_model->get($order['id'], true);
                if (isset($order_params['storefront'])) {
                    foreach (wa()->getRouting()->getByApp('shop') as $domain => $routes) {
                        foreach ($routes as $r) {
                            if (!isset($r['url'])) {
                                continue;
                            }
                            $st = rtrim(rtrim($domain, '/').'/'.$r['url'], '/.*');
                            if ($st == rtrim($order_params['storefront'], '/.*')) {
                                if (isset($r['_name'])) {
                                    $from_name = $r['_name'];
                                }
                                break 2;
                            }
                        }
                    }
                }
            } else {
                $general = $config->getGeneralSettings();
                $from_name = $general['name'];
            }

            $message = new waMailMessage($subject, $body);
            $message->setFrom($from, $from_name);
            $message->setTo([$email => $contact->getName()]);
            $success = $message->send();
        } else {
            $phone = $contact->get('phone', 'default');
            if (!$phone) {
                return ['text' => '<span style="color:red">'._w('Customer phone is not specified').'</span>'];
            }
            $success = (new waSMS())->send($phone, $body, $from ?: null);
        }

        if ($success) {
            $this->waLog('order_message', $order['id']);
            return ['text' => sprintf_wp(_w('Payment link was sent to %s'), $transport)];
        }

        return ['text' => '<span style="color:red">'._w('Error sending message to client. Message is not sent.').'</span>'];
    }

    public function getButton()
    {
        return parent::getButton('data-container="#workflow-content"');
    }

    public function isAvailable($order)
    {
        if ($order === null) {
            return false;
        }
        if (!($order instanceof shopOrder)) {
            $order = new shopOrder($order['id']);
        }

        if (!empty($order['paid_date'])) {
            return false;
        }
        if (!$order['state']->paymentAllowed()) {
            return false;
        }

        $contact = $order['contact'];

        return !empty($contact) && (ifset($contact, 'email', null) || ifset($contact, 'phone', null));
    }

    public function getHTML($order_id)
    {
        $view = $this->getView();
        $order = $this->order_model->getOrder($order_id);
        if (!$order) {
            return null;
        }

        $order_params = $order['params'];
        $contact = new waContact($order['contact_id']);

        $source = ifset($order_params, 'storefront', '');
        if ($source && $source != 'backend' && $source != 'all_sources') {
            $source = trim($source, '/*').'/*';
        }

        $notification_model = new shopNotificationModel();
        $rows = $notification_model->getAllTransportSources();

        $transport = '';
        if ($phone = $contact->get('phone', 'default')) {
            $sms_from = [];
            $transport = 'sms';
            $sms_selected = '';
            if (waSMS::adapterExists()) {
                $sms_config = wa()->getConfig()->getConfigFile('sms');
                foreach ($sms_config as $from => $options) {
                    $sms_from[$from] = $from.' ('.$options['adapter'].')';
                }
            }

            foreach ($rows as $row) {
                if ($row['transport'] == 'sms') {
                    if (!$source || $row['source'] == $source) {
                        $sms_selected = $row['value'];
                        $sms_from[$row['value']] = $row['value'];
                    }
                }
            }

            $view->assign([
                'sms_from'      => $sms_from,
                'sms_selected'  => $sms_selected,
                'contact_phone' => $phone,
            ]);
        }

        if ($e_mail = $contact->get('email', 'default')) {
            $email_from = [];
            $transport = 'email';
            $email_selected = '';
            $email = $this->getConfig()->getGeneralSettings('email');
            if ($email) {
                $email_from[$email] = $email;
            }
            foreach ($rows as $row) {
                if ($row['transport'] == 'email') {
                    if (!$source || $row['source'] == $source) {
                        $email_selected = $row['value'];
                        $email_from[$row['value']] = $row['value'];
                    }
                }
            }

            $view->assign([
                'email_from'     => $email_from,
                'email_selected' => $email_selected,
                'contact_email'  => $e_mail,
            ]);
        }

        $previews = [];
        $payment_url = $this->getPaymentUrl($order);
        $notifications = $notification_model->getByEvent('order.'.$this->getId(), true);
        foreach ($notifications as $notification) {
            if ($notification['transport'] == 'email') {
                $field = 'body';
            } elseif ($notification['transport'] == 'sms') {
                $field = 'text';
            } else {
                continue;
            }

            if (!empty($notification[$field])) {
                $previews[$notification['transport']] = $this->renderNotificationTemplate(
                    $notification,
                    $field,
                    $order,
                    $contact,
                    $payment_url
                );
            }
        }

        $view->assign([
            'transport' => $transport,
            'previews'  => $previews,
        ]);

        return parent::getHTML($order_id);
    }

    protected function getPaymentUrl(array $order)
    {
        $storefront = ifset($order, 'params', 'storefront', '');
        $storefront_domain = null;
        $storefront_route_url = null;

        if ($storefront) {
            foreach (wa()->getRouting()->getByApp('shop') as $domain => $routes) {
                foreach ($routes as $r) {
                    if (!isset($r['url'])) {
                        continue;
                    }
                    $st = rtrim(rtrim($domain, '/').'/'.$r['url'], '/.*');
                    if ($st == rtrim($storefront, '/.*')) {
                        $storefront_domain = $domain;
                        $storefront_route_url = $r['url'];
                        break 2;
                    }
                }
            }
        }

        return wa()->getRouting()->getUrl('shop/frontend/paymentLink', ['hash' => (new shopOrder($order['id']))->getPaymentLinkHash(),], true, $storefront_domain, $storefront_route_url);
    }

    protected function renderNotificationTemplate(array $notification, $field, array $order, waContact $contact, $payment_url)
    {
        if (empty($notification[$field])) {
            return '';
        }
        $template_order = $order;
        $template_order['id'] = shopHelper::encodeOrderId($order['id']);

        $view = $this->getView();
        $view->assign([
            'order'       => $template_order,
            'customer'    => $contact,
            'status'      => $this->getWorkflow()->getStateById($order['state_id'])->getName(),
            'order_url'   => '',
            'action_data' => [],
            'payment_url' => $payment_url,
        ]);

        return $view->fetch('string:'.$notification[$field]);
    }
}
