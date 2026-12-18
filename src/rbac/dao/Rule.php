<?php

declare(strict_types=1);

namespace mon\auth\rbac\dao;

use Throwable;
use mon\thinkORM\Dao;
use mon\auth\rbac\Auth;
use mon\auth\rbac\Validate;
use mon\auth\exception\RbacDaoException;
use mon\auth\rbac\UpdateChildrenService;
use mon\auth\rbac\dao\concern\FreshValidator;

/**
 * 权限规则表
 * 
 * @author Mon <985558837@qq.com>
 * @version 1.0.1   优化代码
 */
class Rule extends Dao
{
    use FreshValidator;

    /**
     * Auth实例
     *
     * @var Auth
     */
    protected $auth;

    /**
     * 验证器
     *
     * @var Validate
     */
    protected $validate = Validate::class;

    /**
     * 自动写入时间戳
     *
     * @var boolean
     */
    protected $autoWriteTimestamp = false;

    /**
     * 构造方法
     *
     * @param Auth $auth Auth实例
     */
    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
        $this->table = $this->auth->getConfig('auth_rule');
        $this->autoWriteTimestamp = $this->auth->getConfig('write_time');
        $this->autoTimeFormat = $this->auth->getConfig('time_format');
        $this->createTime = $this->auth->getConfig('create_time');
        $this->updateTime = $this->auth->getConfig('update_time');
    }

    /**
     * 新增规则
     *
     * @param array $option 规则参数
     * @param array $ext    扩展写入字段
     * @throws RbacDaoException
     * @return integer
     */
    public function add(array $option, array $ext = []): int
    {
        $validate = $this->validate();
        $check = $validate->scope('rule_add')->data($option)->check();
        if (!$check) {
            throw new RbacDaoException('新增权限规则参数错误：' . $validate->getError());
        }

        $status = $option['status'];
        $pid = $option['pid'];
        $pids = '0';
        // 存在父级规则，判断父级状态及获取父级pids
        if ($pid > 0) {
            $parentInfo = $this->where('id', $pid)->field(['id', 'pid', 'pids', 'status'])->get();
            if (!$parentInfo) {
                throw new RbacDaoException('新增权限规则失败： 父级权限规则不存在');
            }
            // 比较状态
            $invalid_status = $this->auth->getConfig('invalid_status');
            if ($parentInfo['status'] == $invalid_status && $status != $invalid_status) {
                throw new RbacDaoException('新增权限规则失败： 父级权限规则为不可用状态下，子级规则必须为不可用状态');
            }

            $pids = $parentInfo['pids'] . ',' . $pid;
        }

        $info = array_merge($ext, [
            'pid'       => $pid,
            'pids'      => $pids,
            'title'     => $option['title'],
            'rule'      => $option['rule'],
            'remark'    => $option['remark'] ?? '',
            'status'    => $status
        ]);
        $rule_id = $this->save($info, true, true);
        if (!$rule_id) {
            throw new RbacDaoException('新增权限规则失败： 新增权限规则失败');
        }

        return intval($rule_id);
    }

    /**
     * 修改规则
     *
     * @param array $option 规则参数
     * @param array $ext    扩展写入字段
     * @return boolean
     */
    public function modify(array $option, array $ext = []): bool
    {
        $validate = $this->validate();
        $check = $validate->scope('rule_modify')->data($option)->check();
        if (!$check) {
            throw new RbacDaoException('修改权限规则参数错误：' . $validate->getError());
        }

        $idx = $option['id'];
        $ruleInfo = $this->where(['id' => $idx])->field(['id', 'pid', 'pids', 'status'])->get();
        if (!$ruleInfo) {
            throw new RbacDaoException('修改权限规则失败： 权限规则不存在');
        }

        $status = $option['status'];
        $pid = $option['pid'];
        $pids = strval($pid > 0 ? $ruleInfo['pids'] : $pid);
        // 是否需要更新后代状态为无效
        $updateChildrenInvalidStatus = $ruleInfo['status'] != $status && $status == $this->auth->getConfig('invalid_status');
        // 是否需要更新pids
        $updatePids = $ruleInfo['pid'] != $pid;
        // 存在父级规则时，无论是否修改父级，均需校验：父级存在、父级状态、不可形成循环层级
        if ($pid > 0) {
            $parentInfo = $this->where('id', $pid)->field(['id', 'pid', 'pids', 'status'])->get();
            if (!$parentInfo) {
                throw new RbacDaoException('修改权限规则失败： 父级权限规则不存在');
            }
            // 禁止将规则挂到自己或自己的后代规则下，避免形成循环层级
            if ($pid == $idx || in_array($idx, explode(',', (string) $parentInfo['pids']))) {
                throw new RbacDaoException('修改权限规则失败： 父级规则不能是自己或自己的后代规则');
            }
            // 比较状态
            $invalid_status = $this->auth->getConfig('invalid_status');
            if ($parentInfo['status'] == $invalid_status && $status != $invalid_status) {
                throw new RbacDaoException('修改权限规则失败： 父级权限规则为不可用状态下，子级规则必须为不可用状态');
            }

            // 修改了父级规则时，需要更新pids
            if ($updatePids) {
                $pids = $parentInfo['pids'] . ',' . $pid;
            }
        }

        // 更新数据
        $this->startTrans();
        try {
            // 并发防护：事务内加锁重读并复核，前面校验阶段读取的数据可能已被并发修改
            $lockedInfo = $this->where(['id' => $idx])->lock(true)->get();
            if (!$lockedInfo
                || $lockedInfo['pid'] != $ruleInfo['pid']
                || $lockedInfo['status'] != $ruleInfo['status']
            ) {
                throw new RbacDaoException('修改权限规则失败： 规则数据已发生变更，请刷新后重试');
            }

            // 修改规则信息
            $modifyInfo = array_merge($ext, [
                'pid'       => $pid,
                'pids'      => $pids,
                'title'     => $option['title'],
                'rule'      => $option['rule'],
                'remark'    => $option['remark'] ?? '',
                'status'    => $status
            ]);
            $save = $this->where(['id' => $idx])->save($modifyInfo);
            if (!$save) {
                throw new RbacDaoException('修改权限规则失败： 修改规则信息失败');
            }

            // 更新后代信息
            if ($updateChildrenInvalidStatus || $updatePids) {
                // 更新pid，需要更新所有后代的pids
                if ($updatePids) {
                    // 传入Dao的连接配置，保证与当前事务在同一连接内执行
                    $sdk = new UpdateChildrenService($this->table, 'id', 'pid', 'pids', $this->getConnection());
                    // 判断是否需要更新状态为无效，更新后代pids信息
                    $save = $updateChildrenInvalidStatus ? $sdk->updateChildrenPidsAndStatus($idx, $pids, $status) : $sdk->updateChildrenPids($idx, $pids);
                } else {
                    // 只更新后代状态，使用 FIND_IN_SET 直接修改后代状态
                    $hasChildren = $this->where('FIND_IN_SET(' . $idx . ', pids)')->get();
                    $save = $hasChildren ? $this->where('FIND_IN_SET(' . $idx . ', pids)')->save(['status' => $status]) : true;
                }
                if (!$save) {
                    throw new RbacDaoException('修改权限规则失败： 批量更新后代节点数据失败');
                }
            }

            $this->commit();
            return true;
        } catch (Throwable $e) {
            // 回滚事务
            $this->rollback();
            throw $e;
        }
    }
}
