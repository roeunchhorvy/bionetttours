<?php return array(
    'root' => array(
        'name' => 'figarts/bookslot',
        'pretty_version' => '0.8.1',
        'version' => '0.8.1.0',
        'reference' => '85eb86d0b98317d5feaf9a09e4aad52109f7cc37',
        'type' => 'wordpress-plugins',
        'install_path' => __DIR__ . '/../../',
        'aliases' => array(),
        'dev' => false,
    ),
    'versions' => array(
        'composer/installers' => array(
            'pretty_version' => 'v1.12.0',
            'version' => '1.12.0.0',
            'reference' => 'd20a64ed3c94748397ff5973488761b22f6d3f19',
            'type' => 'composer-plugin',
            'install_path' => __DIR__ . '/./installers',
            'aliases' => array(),
            'dev_requirement' => false,
        ),
        'figarts/bookslot' => array(
            'pretty_version' => '0.8.1',
            'version' => '0.8.1.0',
            'reference' => '85eb86d0b98317d5feaf9a09e4aad52109f7cc37',
            'type' => 'wordpress-plugins',
            'install_path' => __DIR__ . '/../../',
            'aliases' => array(),
            'dev_requirement' => false,
        ),
        'roundcube/plugin-installer' => array(
            'dev_requirement' => false,
            'replaced' => array(
                0 => '*',
            ),
        ),
        'shama/baton' => array(
            'dev_requirement' => false,
            'replaced' => array(
                0 => '*',
            ),
        ),
    ),
);
