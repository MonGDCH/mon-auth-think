<?php
/*
|--------------------------------------------------------------------------
| API签名权限控制配置文件
|--------------------------------------------------------------------------
| 定义API签名权限控制配置信息
|
*/

declare(strict_types=1);

return [
    // 默认加密盐
    // 注意：默认值占位符由 vendor:publish 替换为随机盐，若未替换（手工复制模板/发布失败）初始化会直接抛异常，
    //      也可直接通过环境变量 AUTH_SIGNATURE_SALT 指定
    'salt'  => env('AUTH_SIGNATURE_SALT', '%s'),
    // 字段映射
    'field' => [
        // app_id字段名
        'app_id'    => 'app_id',
        // 签名字段名
        'signature' => 'signature',
        // 签名时间字段名
        'timestamp' => 'timestamp',
        // 随机字符串字段名
        'noncestr'  => 'noncestr',
        // secret key名
        'secret'    => 'key'
    ],
    // 有效时间，单位秒
    'expire'    => 7200,
    // 数据源配置
    'dao'      => [
        // 驱动，默认数组驱动
        'driver'    => \mon\auth\api\dao\DatabaseDao::class,
        // 构造方法传入参数
        'construct' => [
            // 数组驱动APP应用数据列表，driver驱动为 ArrayDao 时有效
            'data'  => [],
            // 数据库驱动操作表，driver驱动为 DatabaseDao 时有效
            'table' => 'api_sign',
        ]
    ]
];
