<?php
/**
 * 数据库配置：支持直接修改，也支持环境变量覆盖。
 * 生产环境请务必修改默认用户名和密码。
 */
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'xingyu',
        'user' => getenv('DB_USER') ?: 'xingyu',
        'pass' => getenv('DB_PASS') ?: 'xingyu123',
        'charset' => 'utf8mb4',
    ],
];
