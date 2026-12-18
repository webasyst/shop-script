<?php

try {
    $modified_config_path = wa()->getConfig()->getConfigPath('workflow.php', true, 'shop');
    if (file_exists($modified_config_path)) {
        $original_config_path = wa()->getAppPath('lib/config/data/workflow.php', 'shop');
        if (file_exists($original_config_path)) {
            $changed = false;
            $orig_cfg = include($original_config_path);
            $cfg = shopWorkflow::getConfig();

            // Add a new action
            if (empty($cfg['actions']['paymentlink']) && !empty($orig_cfg['actions']['paymentlink'])) {
                $cfg['actions']['paymentlink'] = $orig_cfg['actions']['paymentlink'];

                // Make sure its name is translated. This is a workaround for a fact that gettext localization
                // does not become available right away after an app update.
                if (wa()->getLocale() != 'en_US' && get_class(waLocale::$adapter) != 'waLocalePHPAdapter') {
                    $a = $cfg['actions']['paymentlink'];
                    $loc = new waLocalePHPAdapter();
                    $locale_path = wa()->getAppPath('locale', 'shop');
                    $loc->load(wa()->getLocale(), $locale_path, 'shop', false);
                    $a['name'] = $loc->dgettext('shop', $a['name']);
                    $a['options']['log_record'] = $loc->dgettext('shop', $a['options']['log_record']);
                    $cfg['actions']['paymentlink'] = $a;
                }

                $changed = true;
            }

            // Make it available in certain states independently of whether the action itself has just been added.
            foreach (['new', 'processing'] as $state_id) {
                if (isset($cfg['states'][$state_id]['available_actions']) && !in_array('paymentlink', $cfg['states'][$state_id]['available_actions'])) {
                    $cfg['states'][$state_id]['available_actions'][] = 'paymentlink';
                    $changed = true;
                }
            }

            // Save changes
            if ($changed) {
                shopWorkflow::setConfig($cfg);
            }
        }
    }
} catch (Exception $e) {
    if (class_exists('waLog')) {
        waLog::log(basename(__FILE__).': '.$e->getMessage(), 'shop-update.log');
    }
    exit();
}

try {
    $workflow = new shopWorkflow();
    $action_exists = (bool) $workflow->getActionById('paymentlink');
} catch (Exception $e) {
    $action_exists = false;
    if (class_exists('waLog')) {
        waLog::log(basename(__FILE__).': '.$e->getMessage(), 'shop-update.log');
    }
}

if (!$action_exists) {
    if (class_exists('waLog')) {
        waLog::log(basename(__FILE__).': workflow action paymentlink not found', 'shop-update.log');
    }
    return;
}

$notifications_action = new shopSettingsNotificationsAddAction();
$notifications = $notifications_action->getTemplates();
$events = $notifications_action->getEvents();

if (empty($notifications['order.paymentlink'])) {
    if (class_exists('waLog')) {
        waLog::log(basename(__FILE__).': notification template order.paymentlink not found', 'shop-update.log');
    }
    return;
}

$template = $notifications['order.paymentlink'];
$notifications_model = new shopNotificationModel();
$params_model = new shopNotificationParamsModel();
$existing = (array) $notifications_model->getByEvent('order.paymentlink');
$existing_transports = array_column($existing, 'transport');
$name = ifset($events, 'order.paymentlink', 'name', 'order.paymentlink').' ('._w('Customer').')';

if (!in_array('email', $existing_transports)) {
    $id = $notifications_model->insert([
        'name'      => $name,
        'event'     => 'order.paymentlink',
        'transport' => 'email',
        'status'    => 1,
    ]);
    $params_model->save($id, [
        'to'      => 'customer',
        'subject' => ifset($template, 'subject', ''),
        'body'    => ifset($template, 'body', ''),
    ]);
}

if (!in_array('sms', $existing_transports)) {
    $id = $notifications_model->insert([
        'name'      => $name,
        'event'     => 'order.paymentlink',
        'transport' => 'sms',
        // Keep the SMS template enabled so that it can prefill the message field
        // in the backend workflow form; sending still requires a configured SMS adapter.
        'status'    => 1,
    ]);
    $params_model->save($id, [
        'to'   => 'customer',
        'text' => ifset($template, 'sms', ''),
    ]);
}
