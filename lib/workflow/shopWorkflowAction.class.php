<?php

class shopWorkflowAction extends waWorkflowAction
{
    public $original = false;
    protected $state_id;
    protected $extends;
    /**
     * @var shopOrderModel
     */
    protected $order_model;

    /**
     * @var shopOrderParamsModel
     */
    protected $order_params_model;

    /**
     * @var shopOrderLogModel
     */
    protected $order_log_model;

    /**
     * @var shopOrderItemsModel
     */
    protected $order_items_model;

    /**
     * @param string $id id as stored in database
     * @param waWorkflow $workflow
     * @param array $options option => value
     */
    public function __construct($id, waWorkflow $workflow, $options = array())
    {
        parent::__construct($id, $workflow, isset($options['options']) ? $options['options'] : array());

        $this->order_model = new shopOrderModel();
        $this->order_params_model = new shopOrderParamsModel();
        $this->order_log_model = new shopOrderLogModel();
        $this->order_items_model = new shopOrderItemsModel();

        if (isset($options['name'])) {
            $this->name = waLocale::fromArray($options['name']);
        }
        if (isset($options['state'])) {
            $this->state_id = $options['state'];
        }
        if (isset($options['extends'])) {
            $this->extends = $options['extends'];
        }

        if (empty($this->options['log_record'])) {
            $this->options['log_record'] = $this->getName();
        }
    }

    public function isAvailable($order)
    {
        return true;
    }

    public function getDefaultOptions()
    {
        return array(
            'html' => false,
        );
    }

    /**
     * @return string
     */
    public function getButton()
    {
        if (func_num_args()) {
            $attrs = func_get_arg(0);
        } else {
            $attrs = '';
        }

        $is_wa2 = wa()->whichUI() == '2.0';
        $name = htmlspecialchars($this->getName(), ENT_QUOTES, 'utf-8');
        $description = htmlspecialchars($this->getOption('description', ''), ENT_QUOTES, 'utf-8');
        $icon = $this->getOption('icon');
        $class_icon = $is_wa2 ? 'icon' : 'icon16';

        $convertIcon = function ($icon_class) {
            $isIconConverted = function ($icon) {
                return strpos($icon, 'fas fa-') !== false || strpos($icon, 'fab fa-') !== false || strpos($icon, 'far fa-') !== false;
            };
            if (!$isIconConverted($icon_class)) {
                $icon_class = wa()->getView()->getHelper()->shop->convertIcon($icon_class);
                if (!$isIconConverted($icon_class)) {
                    $icon_class = wa()->getView()->getHelper()->shop->convertIcon("icon16 {$icon_class}");
                    if (!$isIconConverted($icon_class)) {
                        $icon_class = 'fas fa-circle';
                    }
                }
            }
            return $icon_class;
         };

        if ($this->getOption('position') || $this->getOption('top')) {
            // LINK
            if ($is_wa2) {
                $icon = $convertIcon($icon);
                return <<<HTML
                <a {$attrs} href="#" class="wf-action actions-link {$this->getOption('button_class')}" data-action-id="{$this->getId()}" title="{$description}">
                    <span class="icon custom-mr-4"><i class="{$icon}"></i></span> {$name}
                </a>
HTML;
            }

            // 1.3 fallback
            return <<<HTML
            <a {$attrs} href="#" class="wf-action {$this->getOption('button_class')}" data-action-id="{$this->getId()}" title="{$description}">
                <i class="$class_icon {$icon}"></i>{$name}
            </a>
HTML;
        } else {
            // BUTTON
            $button_class = $this->getOption('button_class') ? $this->getOption('button_class') : 'black';
            $class = array(
                'wf-action',
                'button',
                $button_class
            );
            if ($is_wa2) {
                $class[] = 'rounded white';
            }
            $class = implode(' ', array_filter($class));

            $notification_icons = $this->getOption('notification_icons');
            if ($notification_icons) {
                foreach ($notification_icons as &$_icon) {
                    $_icon = '<i class="' . $class_icon . ' ' . $_icon.'"></i>';
                }
                unset($_icon);
                $notification_icons = implode('', $notification_icons);
            } else {
                $notification_icons = '';
            }

            $style = array();
            $border_color = '';
            if ($this->getOption('border_color')) {
                $button_class = '';
                $border_color = '#'.$this->getOption('border_color');
                $style[] = $is_wa2 ? "color: $border_color" : "border-color: $border_color";
            }
            if ($is_wa2) {
                $color = ifempty($border_color, "var(--$button_class)");
                $style[] = "--color: $color";
            }
            $style = implode(';', $style);

            if ($is_wa2) {
                $icon = ifempty($icon, 'circle');

                if (strpos($icon, 'ss ') !== false || strpos($icon, 'icon16 ') !== false) {
                    $icon = $convertIcon($icon);
                } else {
                    $icon = 'fas fa-'.$icon;
                }
                $icon = '<i class="'.$icon.' js-icon custom-mr-4 small text-'.$button_class.'"></i>';

                if ($notification_icons) {
                    $notification_icons = '<span class="s-notification-icon custom-ml-6">'.$notification_icons.'</span>';
                }

                return <<<HTML
<a href="#" {$attrs} class="{$class}" style="{$style}" data-action-id="{$this->getId()}" title="{$description}">
{$icon}<span class="s-text custom-ml-4">{$name}</span>{$notification_icons}
</a>
HTML;
            }

            // 1.3 fallback
            return <<<HTML
<a href="#" {$attrs} class="{$class}" data-action-id="{$this->getId()}" style="{$style}" title="{$description}">{$name}{$notification_icons}</a>
HTML;
        }
    }

    /**
     * Check known fiscalization plugins for partial operation support.
     *
     * Used by Refund and Capture actions to warn user if he's
     * about to do something dangerous with the order.
     */
    protected function checkSupportedFiscalizationPlugins()
    {
        // Plan is to hardcode plugin versions known to properly support
        // partial capture and partial refund operations.
        $plugins = array(
            'komtetkassa' => '999',
            'komtetdelivery' => '999',
            'initprokassa' => '999',
            'fiscalizationlifepay' => '999',
            'atolonline' => '999',
            'courierlite' => '999',
            'ekamru' => '999',
            'modul' => '999',
            'orangedata' => '999',
            'cloudpayment' => '999',
            'nanokassa' => '999',
            'mobika' => '999',
        );
        $active_plugins = wa('shop')->getConfig()->getPlugins();
        $convergence = array_intersect_key($active_plugins, $plugins);
        $uncorrected_plugins = array();

        foreach ($convergence as $plugin_name => $plugin_config) {
            if (version_compare($plugin_config['version'], $plugins[$plugin_name]) < 0) {
                $uncorrected_plugins[] = $plugin_config['name'];
            }
        }

        return $uncorrected_plugins;
    }

    public function getHTML($order_id)
    {
        $action_id = $this->getId();
        $data = array();
        $data['order_id'] = $order_id;
        $data['action_id'] = $this->getId();

        /**
         * @event order_action_form.callback
         * @event order_action_form.pay
         * @event order_action_form.ship
         * @event order_action_form.process
         * @event order_action_form.delete
         * @event order_action_form.restore
         * @event order_action_form.complete
         * @event order_action_form.pickup @since 12.0.0
         * @event order_action_form.comment
         * @event order_action_form.refund
         *
         *
         * @param array [string]mixed $data
         * @param array [string]int $data['order_id']
         * @param array [string]int $data['action_id']
         *
         * @return array[string]string $return[%plugin_id%] html output
         */
        $html = wa('shop')->event('order_action_form.'.$action_id, $data);

        if (empty($html) && !$this->getOption('html')) {
            return null;
        }

        $button_class = $this->getOption('button_class');
        $this->getView()->assign(array(
            'order_id'     => $order_id,
            'action_id'    => $action_id,
            'plugins_html' => $html,
            'button_class' => $button_class,
        ));

        return $this->display();
    }

    /**
     * Does all the actual work this action needs to do.
     * (declared as public for historical reasons only)
     * @param mixed $params implementation-specific parameter passed to $this->run()
     * @return mixed null if this action failed; any data to pass to $this->postExecute() if completed successfully.
     */
    public function execute($params = null)
    {
        return true;
    }

    public function postExecute($order_id = null, $result = null)
    {
        if (!$result) {
            return null;
        }

        $order = $this->getOrder($order_id);
        $order['params'] = $this->order_params_model->get($order_id);

        $data = is_array($result) ? $result : array();
        if (isset($data['id'])) {
            unset($data['id']);
        }
        $data['order_id'] = $order_id;
        $data['action_id'] = $this->getId();

        $data['before_state_id'] = $order['state_id'];
        if ($this->state_id) {
            $data['after_state_id'] = $this->state_id;
        } else {
            $data['after_state_id'] = $order['state_id'];
        }

        if (wa()->getEnv() == 'api' && waRequest::param('api_courier')) {
            $courier = waRequest::param('api_courier');
            $data['contact_id'] = ifempty($courier['contact_id'], 0);
            $data['params']['actor_courier_name'] = $courier['name'];
            $data['params']['actor_courier_id'] = $courier['id'];
        }

        if (empty($this->original)) {
            $this->waLog('order_custom', array('id' => $order_id, 'custom_action_name' => $this->name));
        }
        $data['id'] = $this->order_log_model->add($data);

        $update = isset($result['update']) ? $result['update'] : array();

        if (!empty($order['unsettled']) && (wa()->getEnv() == 'backend')) {
            $update['unsettled'] = 0;
        }

        $update['update_datetime'] = date('Y-m-d H:i:s');
        $data['update'] = $update;

        if ($this->state_id) {
            $update['state_id'] = $this->state_id;
        }
        $update = $this->assignmentAutomation($order, $update);
        $this->order_model->updateById($order['id'], $update);
        $order = $update + $order;

        if (isset($update['params'])) {
            $this->order_params_model->set($order['id'], $update['params'], false);
            $order['params'] = $update['params'] + $update['params'];
        }

        // send notifications
        $silent = false;
        if ((wa()->getEnv() == 'backend') && (waRequest::post('notifications') == 'silent')) {
            $silent = true;
        }

        if (!$silent) {
            shopNotifications::send('order.'.$this->getId(), array(
                'order'       => $order,
                'customer'    => new waContact($order['contact_id']),
                'status'      => $this->getWorkflow()->getStateById($data['after_state_id'])->getName(),
                'action_data' => $data
            ));
        }

        // Clear sales report cache if anything happens to a paid order
        if (!empty($order['paid_date'])) {
            $sales_model = new shopSalesModel();
            if (wa()->getSetting('reports_date_type', 'paid', 'shop') == 'paid') {
                $sales_model->deletePeriod($order['paid_date']);
            } else {
                !empty($order['create_datetime']) && $sales_model->deletePeriod($order['create_datetime']);
            }
        }

        /**
         * @event order_action.callback
         * @event order_action.pay
         * @event order_action.auth
         * @event order_action.capture
         * @event order_action.cancel
         * @event order_action.refund
         * @event order_action.ship
         * @event order_action.process
         * @event order_action.delete
         * @event order_action.restore
         * @event order_action.complete
         * @event order_action.comment
         *
         * @param array [string]mixed $data
         * @param array [string]int $data['order_id']
         * @param array [string]int $data['action_id']
         * @param array [string]int $data['before_state_id']
         * @param array [string]int $data['after_state_id']
         * @param array [string]int $data['id'] Order log record id
         * @param array [string]double $data['params']['refund_amount'] refund amount (at partial refund order_action.refund)
         * @param array [string]int $data['params']['is_delivery_cost_removed']
         * @param array [string]array $data['params']['refund_items'] array of refunded items (at partial refund order_action.refund)
         * @param array [string]int $data['params']['return_stock'] stock id
         * @param array [string]mixed $data['callback_transaction_data'] payment gateway callback formalized data for order_action.callback event
         * @param array [string][string]string $data['callback_transaction_data']['plugin']
         * @param array [string][string]mixed $data['callback_transaction_data']['merchant_id']
         * @param array [string][string]string $data['callback_transaction_data']['date_time'] datetime in 'Y-m-d H:i:s' format
         * @param array [string][string]string $data['callback_transaction_data']['update_datetime'] datetime in 'Y-m-d H:i:s' format
         * @param array [string][string]mixed $data['callback_transaction_data']['order_id']
         * @param array [string][string]string $data['callback_transaction_data']['type'] callback operation type waPayment::OPERATION_*
         * @param array [string][string]string $data['callback_transaction_data']['state'] callback operation state waPayment::STATE_*
         *
         */
        wa('shop')->event('order_action.'.$this->getId(), $data);
        return $data;
    }

    /**
     * @param string $template suffix to add to template basename
     * @return string template file basename for this action. Can be overridden in subclasses.
     */
    protected function getTemplateBasename($template = '')
    {
        $name = substr(get_class($this), 12).($template ? '_'.$template : '').$this->getView()->getPostfix();
        $template_path = $this->getTemplateDir().$name;
        if (!$this->getView()->templateExists($template_path)) {
            $name = 'Action'.$this->getView()->getPostfix();
        }
        return $name;
    }

    /**
     * @return string dir to look template files in (path with trailing slash)
     */
    protected function getTemplateDir()
    {
        if (wa()->whichUI() == '1.3') {
            return $this->workflow->getPath('/templates/legacy/');
        }

        return $this->workflow->getPath('/templates/');
    }

    /**
     * @return shopConfig
     */
    protected function getConfig()
    {
        static $config;
        if (empty($config)) {
            $config = wa('shop')->getConfig();
            /**
             * @var shopConfig $config
             */
        }
        return $config;
    }

    /**
     * @param $order_id
     * @return null|waPayment|waIPaymentRefund
     */
    protected function getPaymentPlugin($order_id)
    {
        $plugin = null;
        $payment_id = $this->order_params_model->getOne($order_id, 'payment_id');
        if ($payment_id) {
            try {
                $plugin = shopPayment::getPlugin(null, $payment_id);
            } catch (waException $ex) {
                //log it
            }
        }
        return $plugin;
    }

    protected function getPaymentTransactions(&$plugin, $order_id)
    {
        if (empty($plugin)) {
            $plugin = $this->getPaymentPlugin($order_id);
        }
        if ($plugin) {
            $transactions = $plugin->getAvailableTransactions($order_id);
        } else {
            $transactions = array();
        }
        return $transactions;
    }

    /**
     * @param int|array $order
     * @return null|waShipping
     */
    protected function getShippingPlugin($order)
    {
        $plugin = null;
        if (is_array($order)) {
            if (isset($order['params'])) {
                $shipping_id = ifset($order['params']['shipping_id']);
            } else {
                $order_id = $order['id'];
            }
        } else {
            $order_id = $order;
        }
        if (!empty($order_id) && empty($shipping_id)) {
            $shipping_id = $this->order_params_model->getOne($order_id, 'shipping_id');
        }
        if (!empty($shipping_id)) {
            try {
                $plugin = shopShipping::getPlugin(null, $shipping_id);
            } catch (waException $ex) {
                //TODO log it
            }
        }
        return $plugin;
    }

    /**
     * Declare fees (commissions) for the order based on fee_percent options
     * of the payment and shipping plugins associated with the order.
     *
     * Fees are declared as preliminary estimates; a later declaration overwrites
     * a preliminary record, while an existing final (non-preliminary) fee is kept.
     *
     * @param int $order_id
     * @return void
     */
    protected function declareFees($order_id)
    {
        $order = $this->order_model->getById($order_id);
        if (!$order || empty($order['total'])) {
            return;
        }
        $order['params'] = $this->order_params_model->get($order_id);

        if (!empty($order['params']['payment_id'])) {
            try {
                $payment_info = shopPayment::getPluginInfo($order['params']['payment_id']);
                $fee_percent = ifset($payment_info, 'options', 'fee_percent', null);
                $fee_percent = (float)ifset($fee_percent, ifset($payment_info, 'info', 'fee_percent', 0.0));
                if ($fee_percent > 0 && ($payment_plugin = $this->getPaymentPlugin($order_id))) {
                    $fee_amount = round($order['total'] * $fee_percent / 100, 2);
                    shopPayment::getInstance()->declareFees(
                        $order_id,
                        $payment_plugin,
                        $fee_amount,
                        "{$payment_info['name']} {$fee_percent}%",
                        false,
                        true
                    );
                }
            } catch (waException $ex) {
                // Fee declaration must not break the workflow action
            }
        }

        if (!empty($order['params']['shipping_id'])) {
            try {
                $shipping_info = shopShipping::getPluginInfo($order['params']['shipping_id']);
                $fee_percent = ifset($shipping_info, 'options', 'fee_percent', null);
                $fee_percent = (float)ifset($fee_percent, ifset($shipping_info, 'info', 'fee_percent', 0.0));
                if ($fee_percent > 0 && ($shipping_plugin = $this->getShippingPlugin($order))) {
                    $fee_amount = round($order['total'] * $fee_percent / 100, 2);
                    shopShipping::getInstance()->declareFees(
                        $order_id,
                        $shipping_plugin,
                        $fee_amount,
                        "{$shipping_info['name']} {$fee_percent}%",
                        false,
                        true
                    );
                }
            } catch (waException $ex) {
                // Fee declaration must not break the workflow action
            }
        }
    }

    protected function getOrder(&$order_id, $extend = false)
    {
        if (is_array($order_id)) {
            $order = $order_id;
            $order_id = $order['id'];

            if ($extend) {
                $order += $this->order_model->getById($order_id);
            }
        } else {
            $order = $this->order_model->getById($order_id);
        }
        return $order;
    }

    protected function waLog($action, $order_id, $subject_contact_id = null, $contact_id = null)
    {
        if (!class_exists('waLogModel')) {
            wa('webasyst');
        }
        $log_model = new waLogModel();
        return $log_model->add($action, $order_id, $subject_contact_id, $contact_id);
    }

    /**
     * @param string $state
     * @param array|int $order_id
     * @param array $params
     * @return array
     */
    public function setPackageState($state, $order_id, $params = array())
    {
        $order = $this->getOrder($order_id, true);

        $result = array();

        if ($order && ($shipping_plugin = $this->getShippingPlugin($order))) {

            $order['items'] = $this->order_items_model->getItems($order['id']);
            $order['params'] = $this->order_params_model->get($order['id']);

            $wa_order = shopShipping::getOrderData($order, $shipping_plugin);
            if (method_exists($shipping_plugin, 'setPackageState')) {
                try {
                    $total = array();
                    if (isset($order['params']['package_total_weight'])) {
                        $total['total_weight'] = $order['params']['package_total_weight'];
                    }
                    if (isset($order['params']['package_total_height'])
                        && isset($order['params']['package_total_width'])
                        && isset($order['params']['package_total_length'])
                    ) {
                        $total['total_height'] = $order['params']['package_total_height'];
                        $total['total_width'] = $order['params']['package_total_width'];
                        $total['total_length'] = $order['params']['package_total_length'];
                    }

                    if (!empty($total)) {
                        $params += shopShipping::convertTotalDimensions($total, $shipping_plugin);
                    }

                    if (!empty($order['params']['payment_id'])) {
                        try {
                            $payment = shopPayment::getPluginInfo($order['params']['payment_id']);
                            $params['payment_type'] = array_keys(ifset($payment, 'options', 'payment_type', []));
                        } catch (waException $ex) {
                            ;//Plugin not found;
                        }
                    }

                    $data = $shipping_plugin->setPackageState($wa_order, $state, $params);
                    if ($data !== null) {
                        if (is_array($data)) {
                            switch ($state) {
                                case waShipping::STATE_CANCELED:
                                    $icon = '<i class="icon16 trash"></i> ';
                                    $template = _w("Order shipping via <strong>%s</strong> service was canceled.");
                                    break;
                                case waShipping::STATE_DRAFT:
                                    $icon = '<i class="icon16 cheatsheet"></i> ';
                                    $template = _w("Order is being prepared for shipping via <strong>%s</strong> service.");
                                    break;
                                case waShipping::STATE_READY:
                                    $icon = '<i class="icon16 agreement"></i> ';
                                    $template = _w("Order is ready for shipping via <strong>%s</strong> service.");
                                    break;
                                default:
                                    $icon = '<i class="icon16 export"></i> ';
                                    $template = _w("Order details were sent to shipping service <strong>%s</strong>.");
                                    break;
                            }

                            $result['text'] = $icon.' '.sprintf($template, $wa_order->shipping_name);

                            if (isset($data['view_data'])) {
                                $result['text'] .= '<br/>'.$data['view_data'];
                                unset($data['view_data']);
                            }

                            $order_params = array();
                            foreach ($data as $key => $value) {
                                if ($key === 'tracking_number') {
                                    $order_params['tracking_number'] = $value;
                                }
                                $order_params['shipping_data_'.$key] = $value;
                            }

                            if ($order_params) {
                                $this->order_params_model->set($order['id'], $order_params, false);
                            }
                        } else {
                            if ($data === false) {

                            } else {
                                $result['text'] = '<i class="icon16 no"></i> ';
                                $template = _w("An error has occurred during the interaction with shipping service <strong>%s</strong>.");

                                $result['text'] .= sprintf($template, $wa_order->shipping_name);
                                $result['text'] .= "\n";
                                $result['text'] .= $data;
                            }
                        }


                    }
                } catch (Exception $ex) {
                    waLog::log($ex->getMessage(), 'shop/workflow.log');
                }
            }
        }

        if (!empty($params['log']) && $result) {
            $result['order_id'] = $order_id;
            $result['action_id'] = $this->getId();

            $result['before_state_id'] = $order['state_id'];

            $result['after_state_id'] = $order['state_id'];

            if (wa()->getEnv() == 'api' && waRequest::param('api_courier')) {
                $courier = waRequest::param('api_courier');
                $result['contact_id'] = ifempty($courier['contact_id'], 0);
                $result['params']['actor_courier_name'] = $courier['name'];
                $result['params']['actor_courier_id'] = $courier['id'];
            }

            return $this->order_log_model->add($result);
        }
        return $result;
    }

    public function getErrorData()
    {
        return array();
    }

    protected function getShippingFields($order_id, $state)
    {
        $controls = array();
        if ($shipping_plugin = $this->getShippingPlugin($order_id)) {
            $order = $this->getOrder($order_id, true);

            $order['items'] = $this->order_items_model->getItems($order['id']);
            $order['params'] = $this->order_params_model->get($order['id']);

            $params = array();
            $params['namespace'] = 'shipping_data';
            $params['title_wrapper'] = '%s';
            $params['description_wrapper'] = '<p class="hint">%s</p>';
            $params['control_wrapper'] = <<<HTML
<div class="field">
    <div class="name">%s</div>
    <div class="value">%s %s</div>
</div>
HTML;
            $params['control_separator'] = '</div><div class="value">';

            $wa_order = shopShipping::getOrderData($order, $shipping_plugin);
            if ($shipping_fields = $shipping_plugin->getStateFields($state, $wa_order)) {
                foreach ($shipping_fields as $name => $control) {
                    if (!empty($order['params']['shipping_data_'.$name])) {
                        $control['value'] = $order['params']['shipping_data_'.$name];
                    }
                    $control = array_merge($control, $params);
                    $controls[$name] = waHtmlControl::getControl($control['control_type'], $name, $control);
                }
            }
        }
        return $controls;
    }

    /**
     * @param $order
     * @param $update
     * @return array
     * @throws waDbException
     * @throws waException
     */
    protected function assignmentAutomation($order, $update)
    {
        $compare = function ($a, $b, $op) {
            if ($op === '==') {
                return $a == $b;
            } elseif ($op === '!=') {
                return $a != $b;
            } elseif ($op === '>') {
                return $a > $b;
            } elseif ($op === '<') {
                return $a < $b;
            }
            return false;
        };
        $getAssignedContactId = function($r_data) {
            switch (ifset($r_data, 'assignment', null)) {
                case 'user_action':
                    return wa()->getUser()->getId();
                case 'user_id':
                    $user = new waContact(ifset($r_data, 'user_id', 0));
                    return ($user->exists() ? $user->getId() : null);
                case 'user_low_busy':
                    if ($user_group = ifset($r_data, 'user_group', 0)) {
                        $user_ids = null;
                        if ($user_group !== 'all') {
                            $users = shopHelper::getUsersTeamGroup($user_group);
                            $user_ids = array_keys($users);
                        }
                        $user_id = (new shopOrderModel())->query("
                            SELECT wc.id, COUNT(so.assigned_contact_id) AS cnt
                            FROM wa_contact wc
                            LEFT JOIN shop_order so ON so.assigned_contact_id = wc.id AND so.state_id NOT IN ('completed', 'deleted', 'refunded')
                            WHERE wc.is_user = 1".(isset($user_ids) ? ' AND wc.id IN (?)' : '')."
                            GROUP BY wc.id
                            ORDER BY cnt, wc.id
                        ", [$user_ids])->fetchField();

                        return ($user_id ?: null);
                    }
                    return null;
                case 'user_reset':
                default:
                    return null;
            }
        };

        if (!shopLicensing::isPremium()) {
            return $update;
        }

        $assign_rules_model = new shopOrderAssignRulesModel();
        $rules = $assign_rules_model->getByField('action_id', $this->getId(), true);
        $assigned_contact_id = ifset($order, 'assigned_contact_id', null);
        if (!$rules) {
            return $update;
        }

        if (empty($order['params'])) {
            $order['params'] = $this->order_params_model->get($order['id']);
        }
        if (empty($order['items'])) {
            $order['items'] = $this->order_items_model->getItems($order['id']);
        }

        foreach ($rules as $rule) {
            $conditions = ifset($rule, 'conditions', []);
            $rule_data = ifset($rule, 'rule_data', []);
            $found = empty($conditions);
            foreach ($conditions as $_condition) {
                $operator = ifempty($_condition, 'compare_op', null);

                if ($storefront = ifset($_condition, 'by_storefront', null)) {
                    if ($compare(ifset($order, 'params', 'storefront', ''), $storefront, $operator)) {
                        $found = true;
                    }
                } elseif ($amount = ifset($_condition, 'by_amount', null)) {
                    if ($compare(ifset($order, 'total', ''), $amount, $operator)) {
                        $found = true;
                    }
                } elseif ($channel_id = ifset($_condition, 'by_channel_id', null)) {
                    if (preg_match('#^([a-z0-9]+):(\d+)$#', ifset($order, 'params', 'sales_channel', ''), $matches)) {
                        if ($compare($matches[2], $channel_id, $operator)) {
                            $found = true;
                        }
                    }
                } elseif ($payment_id = ifset($_condition, 'by_payment_id', null)) {
                    if ($compare(ifset($order, 'params', 'payment_id', ''), $payment_id, $operator)) {
                        $found = true;
                    }
                } elseif ($shipping_id = ifset($_condition, 'by_shipping_id', null)) {
                    if ($compare(ifset($order, 'params', 'shipping_id', ''), $shipping_id, $operator)) {
                        $found = true;
                    }
                } elseif ($customer_group_id = ifset($_condition, 'by_customer_group_id', null)) {
                    $customer = new shopCustomer(ifset($order, 'contact_id', 0));
                    if ($customer->exists()) {
                        $customer_groups = $customer->getCategories();
                        $available = in_array($customer_group_id, $customer_groups);
                        if ($compare(($available ? $customer_group_id : 0), $customer_group_id, $operator)) {
                            $found = true;
                        }
                    }
                } elseif ($prod_type_id = ifset($_condition, 'by_prod_type_id', null)) {
                    $product_ids = array_column($order['items'], 'product_id');
                    $product_model = new shopProductModel();
                    $available = $product_model->select('COUNT(*)')->where('id IN (?) AND type_id = ?', [$product_ids, (int) $prod_type_id])->fetchField();
                    if ($compare(($available ? $prod_type_id : 0), $prod_type_id, $operator)) {
                        $found = true;
                    }
                } elseif ($sku_id = ifset($_condition, 'by_sku_id', null)) {
                    $sku_ids = array_column($order['items'], 'sku_id');
                    if (in_array($sku_id, $sku_ids)) {
                        $found = true;
                    }
                } elseif ($stock_id = ifset($_condition, 'by_stock_id', null)) {
                    $available = in_array($stock_id,  array_column($order['items'], 'stock_id'));
                    if ($compare(($available ? $stock_id : 0), $stock_id, $operator)) {
                        $found = true;
                    }
                }

                if ($found) {
                    break;
                }
            }

            if ($found) {
                $assigned_contact_id = $getAssignedContactId($rule_data);
                break;
            }
        }

        if ($assigned_contact_id) {
            $user_role = shopRights::getUserRole($assigned_contact_id);
            if ($field_name = ifset($user_role, 'role_field', null)) {
                if (!empty($update[$field_name])) {
                    $assigned_contact_id = $update[$field_name];
                }
                $update['assigned_contact_id'] = $assigned_contact_id;
                $update[$field_name] = $assigned_contact_id;
                $update['params'][$field_name] = $assigned_contact_id;
            }
        }

        return $update;
    }
}
