<?php
/*
|--------------------------------------------------------------------------
| RBAC权限控制配置文件
|--------------------------------------------------------------------------
| 定义RBAC权限控制配置信息
|
*/

declare(strict_types=1);

return [
    // 角色表             
    'auth_role'         => 'auth_role',
    // 用户-角色关系表     
    'auth_role_access'  => 'auth_access',
    // 权限规则表    
    'auth_rule'         => 'auth_rule',
    // 超级管理员权限标志       
    'admin_mark'        => '*',
    // 有效的状态值
    'effective_status'  => 1,
    // 无效的状态值
    'invalid_status'    => 0,
    // 是否自动写入时间戳
    'write_time'        => false,
    // 时间写入格式化
    'time_format'       => 'Y-m-d H:i:s',
    // 创建时间字段名
    'create_time'       => 'create_time',
    // 更新时间字段名
    'update_time'       => 'update_time',
    // 是否触发事件
    'trigger_event'     => false,
];
