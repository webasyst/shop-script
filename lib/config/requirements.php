<?php
return array(
    'app.installer' => array(
        'version' => '>=4.5.0', //don't use 'latest' for the framework as it may block installer.product.install API flow
        'strict' => true,
    ),
    'app.site' => array(
        'version' => '>=3.6.0',
        'strict' => true,
    ),
    'php' => array(
        'version' => '>=8.2.35',
        'strict'  => true,
    ),
);
