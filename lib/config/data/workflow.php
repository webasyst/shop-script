<?php

return array(
    'states'  => array(
        'new'        => array(
            'name'              => _w('New'),
            'options'           => array(
                'icon'  => 'icon16 ss new',
                'style' => array(
                    'color'       => '#22d13d',
                    'font-weight' => 'bold',
                ),
            ),
            'available_actions' => array(
                'process',
                'paymentlink',
                'initpay',
                'pay',
                'fulfilling',
                'ship',
                'complete',
                'comment',
                'edit',
                'editcode',
                'editshippingdetails',
                'message',
                'delete',
                'sendpin',
            ),
        ),
        'fbs'        => array(
            'name'              => _w('FBS'),
            'options'           => array(
                'icon'  => 'fas fa-store',
                'style' => array(
                    'color' => '#22d13d',
                ),
            ),
            'payment_allowed'   => false,
            'available_actions' => array(
                'fulfilling',
                'complete',
                'comment',
                'edit',
                'editcode',
                'editshippingdetails',
                'message',
                'delete',
            ),
        ),
        'fbm'        => array(
            'name'              => _w('FBM'),
            'options'           => array(
                'icon'  => 'fas fa-warehouse',
                'style' => array(
                    'color' => '#22d13d',
                ),
            ),
            'payment_allowed'   => false,
            'available_actions' => array(
                'complete',
                'comment',
                'edit',
                'editcode',
                'editshippingdetails',
                'message',
                'delete',
            ),
        ),
        'processing' => array(
            'name'              => _w('Confirmed'),
            'options'           => array(
                'icon'  => 'icon16 ss confirmed',
                'style' => array(
                    'color'      => '#22d13d',
                    'font-style' => 'italic',
                ),
            ),
            'available_actions' => array(
                'paymentlink',
                'initpay',
                'pay',
                'fulfilling',
                'ship',
                'complete',
                'comment',
                'edit',
                'editcode',
                'editshippingdetails',
                'message',
                'delete',
                'sendpin',
            ),
        ),
        'auth'       => array(
            'name'              => _w('Payment is authorized'),
            'options'           => array(
                'icon'  => 'icon16 ss flag-white',
                'style' => array(
                    'color'      => '#ff6c00',
                    'font-style' => 'italic',
                ),
            ),
            'available_actions' => array(
                'capture',
                'cancel',
                'comment',
                'message',
                'sendpin',
            ),
        ),
        'paid'       => array(
            'name'              => _w('Paid'),
            'options'           => array(
                'icon'  => 'icon16 ss flag-yellow',
                'style' => array(
                    'color'       => '#f3c200',
                    'font-weight' => 'bold',
                    'font-style'  => 'italic',
                ),
            ),
            'available_actions' => array(
                'fulfilling',
                'ship',
                'editcode',
                'editshippingdetails',
                'complete',
                'refund',
                'comment',
                'message',
                'sendpin',
            ),
        ),
        'fulfilling' => array(
            'name'              => _w('Fulfilling'),
            'options'           => array(
                'icon'  => 'fas fa-boxes',
                'style' => array(
                    'color' => '#ff6c00',
                )
            ),
            'available_actions' => array(
                'ship',
                'editcode',
                'editshippingdetails',
                'complete',
                'comment',
                'delete',
                'message',
            ),
        ),
        'shipped'    => array(
            'name'              => _w('Sent'),
            'options'           => array(
                'icon'  => 'icon16 ss sent',
                'style' => array(
                    'color'      => '#1a9afe',
                    'font-style' => 'italic',
                ),
            ),
            'available_actions' => array(
                'editcode',
                'editshippingdetails',
                'complete',
                'comment',
                'delete',
                'message',
                'sendpin',
            ),
        ),
        'completed'  => array(
            'name'              => _w('Completed'),
            'options'           => array(
                'icon'  => 'icon16 ss completed',
                'style' => array(
                    'color' => '#7256ee',
                ),
            ),
            'available_actions' => array(
                'editcode',
                'comment',
                'refund',
                'message',
            ),
        ),
        'pos'        => array(
            'name'              => _w('POS'),
            'options'           => array(
                'icon'  => 'fas fa-cash-register',
                'style' => array(
                    'color'       => '#89CE89',
                ),
            ),
            'available_actions' => array(
                'initpay',
                //'pay',
                'complete',
                'comment',
                'edit',
                'editcode',
                'editshippingdetails',
                'message',
                'delete',
                'sendpin',
            ),
        ),
        'pickup' => array(
            'name'              => _w('For pickup'),
            'options'           => array(
                'icon'  => 'fas fa-map-marker-alt',
                'style' => array(
                    'color'       => '#2C70E2',
                    'font-weight' => 'bold',
                ),
            ),
            'available_actions' => array(
                'pickup',
                'initpay',
                'comment',
                'edit',
                'editcode',
                'editshippingdetails',
                'message',
                'delete',
                'sendpin',
            ),
        ),
        'refunded'   => array(
            'name'              => _w('Refunded'),
            'options'           => array(
                'icon'  => 'icon16 ss refunded',
                'style' => array(
                    'color' => '#ed2509',
                ),
            ),
            'available_actions' => array(
                'message',
            ),
        ),
        'deleted'    => array(
            'name'              => _w('Deleted'),
            'options'           => array(
                'icon'  => 'icon16 ss trash',
                'style' => array(
                    'color' => '#89a',
                ),
            ),
            'available_actions' => array(
                'restore',
                'message',
            ),
        ),

    ),
    'actions' => array(
        'create'              => array(
            'classname' => 'shopWorkflowCreateAction',
            'internal'  => true,
            'name'      => _w('Create'),
            'options'   => array(
                'log_record' => _w('Order was placed'),
            ),
            'state'     => 'new',
        ),
        'process'             => array(
            'classname' => 'shopWorkflowProcessAction',
            'name'      => _w('Process'),
            'options'   => array(
                'log_record'   => _w('Order was confirmed and accepted for processing'),
                'button_class' => 'green',
                'icon'         => 'play',
                'description'  => sprintf(_w('Order status will be changed to “%s”.'), _w('Processing')),
            ),
            'state'     => 'processing',
        ),
        'paymentlink' => array(
            'classname' => 'shopWorkflowPaymentlinkAction',
            'name'      => _w('Payment link'),
            'options'   => array(
                'icon'       => 'fas fa-link',
                'button_class' => 'blue',
                'log_record' => _w('Payment link'),
            ),
        ),
        'pay'                 => array(
            'classname' => 'shopWorkflowPayAction',
            'name'      => _w('Paid'),
            'options'   => array(
                'log_record'   => _w('Order was paid'),
                'button_class' => 'yellow',
                'icon'         => 'receipt',
                'description'  => sprintf(_w('Order status will be changed to “%s”.'), _w('Paid'))
                    .' '._w('A payment date will be saved.'),
            ),
            'state'     => 'paid',
        ),
        'initpay'       => array(
            'classname' => 'shopWorkflowInitpayAction',
            'name'      => _w('Initiate POS payment'),
            'options'   => array(
                'log_record'   => _w('Order sent to payment terminal in manual mode'),
                'button_class' => 'green',
                'description'  => _w('Sends order to payment terminal in manual mode.'),
                'position' => 'top',
                'icon' => 'fas fa-cash-register',
            ),
        ),
        'fulfilling'          => array(
            'classname' => 'shopWorkflowFulfillingAction',
            'name'      => _w('Start fulfillment'),
            'state'     => 'fulfilling',
            'options'   => array(
                'log_record'   => _w('Order sent to fulfillment'),
                'button_class' => 'orange',
                'icon'       => 'boxes',
            ),
        ),
        'ship'                => array(
            'classname' => 'shopWorkflowShipAction',
            'name'      => _w('Sent'),
            'options'   => array(
                'log_record'   => _w('Order was shipped'),
                'button_class' => 'blue',
                'icon'         => 'truck',
                'description'  => sprintf(_w("Order status will be changed to “%s”."), _w('Sent')),
            ),
            'state'     => 'shipped',
        ),
        'refund'              => array(
            'classname' => 'shopWorkflowRefundAction',
            'name'      => _w('Refund'),
            'options'   => array(
                'log_record'   => _w('Order was refunded'),
                'button_class' => 'red',
                'icon' => 'times',
                'description'  => sprintf(_w("Order status will be changed to “%s”."), _w('Refunded'))
                    .' '._w('Quantities of ordered products and their SKUs, if non-empty, will be increased accordingly. Order payment date will be cleared.'),
            ),
            'state'     => 'refunded',
        ),
        /*
                'split' => array(
                    'classname' => 'shopWorkflowSplitAction',
                    'name' => _w('Split order'),

                ),
        */
        'edit'                => array(
            'classname' => 'shopWorkflowEditAction',
            'name'      => _w('Edit order'),
            'options'   => array(
                'position'   => 'top',
                'icon'       => 'edit',
                'log_record' => _w('Order was edited'),
            ),
        ),
        'editcode' => array(
            'classname' => 'shopWorkflowEditcodeAction',
            'name' => _w('Edit product codes'),
            'options' => array(
                'position' => 'top',
                'icon' => 'ss parameter',
                'log_record' => _w('Product codes were changed'),
            ),
        ),
        'editshippingdetails' => array(
            'classname' => 'shopWorkflowEditshippingdetailsAction',
            'name'      => _w('Edit shipping details'),
            'options'   => array(
                'position'   => 'top',
                'icon'       => 'clock',
                'log_record' => _w('Shipping details changed'),
            ),
        ),
        'delete'              => array(
            'classname' => 'shopWorkflowDeleteAction',
            'name'      => _w('Delete'),
            'options'   => array(
                'log_record'  => _w('Order was deleted'),
                'icon'         => 'trash-alt',
                'button_class' => 'gray',
                'description' => sprintf(_w('Order status will be changed to “%s”.'), _w('Deleted'))
                    .' '._w('Quantities of ordered products and their SKUs, if non-empty, will be increased accordingly. Order payment date will be cleared.'),
            ),
            'state'     => 'deleted',
        ),
        'restore'             => array(
            'classname' => 'shopWorkflowRestoreAction',
            'name'      => _w('Restore'),
            'options'   => array(
                'icon'         => 'redo',
                'log_record'   => _w('Order was re-opened'),
                'button_class' => 'green',
                'description'  => _w('Order status will be changed to the one the order had before deletion.'),
            ),
        ),
        'complete'            => array(
            'classname' => 'shopWorkflowCompleteAction',
            'name'      => _w('Mark as Completed'),
            'options'   => array(
                'log_record'   => _w('Order was marked as completed'),
                'button_class' => 'purple',
                'icon'         => 'flag-checkered',
                'description'  => sprintf(_w('Order status will be changed to “%s”.'), _w('Completed'))
                    .' '._w('A payment date will be saved.'),
            ),
            'state'     => 'completed',
        ),
        'message' => array(
            'classname' => 'shopWorkflowMessageAction',
            'name'      => _w('Contact customer'),
            'options'   => array(
                'position'   => 'top',
                'icon'       => 'email',
                'log_record' => _w('Message was sent'),
            ),
        ),
        'comment'  => array(
            'classname' => 'shopWorkflowCommentAction',
            'name'      => _w('Add comment'),
            'options'   => array(
                'position'     => 'bottom',
                'icon'         => 'comment',
                'button_class' => 'inline-link',
                'log_record'   => _w('A comment was added for the order'),
            ),
        ),
        'callback' => array(
            'classname' => 'shopWorkflowCallbackAction',
            'internal'  => true,
            'name'      => _w('Callback'),
            'options'   => array(
                'log_record' => _w('Callback'),
            ),

        ),
        'auth' => array(
            'classname' => 'shopWorkflowAuthAction',
            'internal'  => true,
            'name'      => _w('Authorize payment'),
            'state'     => 'auth',
            'options'   => array(
                'log_record' => _w('Payment was authorized'),
            ),

        ),
        'settle'   => array(
            'classname' => 'shopWorkflowSettleAction',
            'internal'  => true,
            'name'      => _w('Merge'),
            'options'   => array(
                'log_record' => _w('Order was settled'),
            ),
        ),
        'cancel'   => array(
            'classname' => 'shopWorkflowCancelAction',
            'internal'  => true,
            'name'      => _w('Cancel payment'),
            'state'     => 'refunded',
            'options'   => array(
                'button_class' => 'gray',
                'icon'         => 'times',
                'log_record'   => _w('Order payment was canceled'),
            ),
        ),
        'capture'  => array(
            'classname' => 'shopWorkflowCaptureAction',
            'internal'  => true,
            'state'     => 'paid',
            'name'      => _w('Capture payment'),
            'options'   => array(
                'button_class' => 'orange',
                'icon'         => 'receipt',
                'log_record'   => _w('Order payment was captured'),
            ),
        ),
        'pickup' => array(
            'classname' => 'shopWorkflowPickupAction',
            'name'      => _w('Pick up'),
            'state'     => 'pickup',
            'options'   => array(
                'log_record'   => _w('Order was picked up'),
                'button_class' => 'purple',
                'icon'         => 'flag-checkered',
            ),
        ),
        'sendpin' => array(
            'classname' => 'shopWorkflowSendpinAction',
            'name'      => _w('Resend PIN'),
            'options'   => array(
                'position'   => 'top',
                'icon'       => 'fas fa-key',
                'log_record' => _w('PIN was resent'),
            ),
        ),
    ),
);
