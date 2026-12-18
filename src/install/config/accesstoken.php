<?php
/*
|--------------------------------------------------------------------------
| 访问令牌权限控制配置文件
|--------------------------------------------------------------------------
| 定义AccessToken权限控制配置信息
|
*/

declare(strict_types=1);

return [
    // 默认加密盐
    // 注意：默认值占位符由 vendor:publish 替换为随机盐，若未替换（手工复制模板/发布失败）初始化会直接抛异常，
    //      也可直接通过环境变量 AUTH_ACCESS_TOKEN_SALT 指定
    'salt'      => env('AUTH_ACCESS_TOKEN_SALT', '%s'),
    // 字段映射
    'field'     => [
        // app_id字段名
        'app_id'    => 'app_id',
        // 有效时间字段名
        'expire'    => 'expire',
        // 签发的IP
        'ip'        => 'ip',
    ],
    // 有效时间，单位秒
    'expire'    => 7200,
    // Token签发格式：gcm=AES-256-GCM认证加密（推荐），nbed64=旧版自研加密
    'token_format'  => 'gcm',
    // 兼容解析旧版格式token（迁移期双读，确认存量token全部过期后可关闭）
    'legacy_parse'  => true,
    // 数据源配置
    'dao'      => [
        // 驱动，默认数组驱动
        'driver'    => \mon\auth\api\dao\ArrayDao::class,
        // 构造方法传入参数
        'construct'    => [
            // 数组驱动APP应用数据列表，driver驱动为 ArrayDao 时有效
            'data'  => [
                // [
                //     // 应用ID
                //     'app_id'        => 'TEST123456789',
                //     // 应用秘钥
                //     'secret'        => 'klasjhghaalskfjqwpetoijhxc',
                //     // 应用名称
                //     'name'          => '测试',
                //     // 应用状态，1有效 0无效
                //     'status'        => 1,
                //     // 应用过期时间
                //     'expired_time'  => '',
                // ]
            ],
            // 数据库驱动操作表，driver驱动为 DatabaseDao 时有效
            'table'     => 'api_sign',
        ]
    ]
];
