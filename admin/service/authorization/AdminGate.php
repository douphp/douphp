<?php

/**
 * DouPHP®
 * ------------------------------------------------------------------------------------
 * 版权所有 2013-2026 漳州豆壳网络科技有限公司，并保留所有权利。
 * 网站地址: http://www.douphp.com
 * ------------------------------------------------------------------------------------
 * 这不是一个自由软件！您只能在遵守授权协议前提下对程序代码进行修改和使用；不允许对程序代码以任何形式任何目的的再发布。
 * 授权协议: http://www.douphp.com/license.html
 * ------------------------------------------------------------------------------------
 * Author: DouCo® Co.,Ltd.
 * Release Date: 2026-12-12
 */

namespace Dou\Admin\Service\Authorization;

use Dou\Admin\Service\Menu\AdminMenuService;
use Dou\Core\Service\BaseService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台模块访问授权判定。
 *
 * 承载「当前登录管理员能否访问指定后台模块 / 动作」的判定逻辑。
 * 调用面：{@see \Dou\Admin\Middleware\PermissionMiddleware} 在身份注入完成后调用。
 */
class AdminGate extends BaseService
{
    /** @var AdminMenuService */
    private $menuService;

    /**
     * @param AdminMenuService $menuService 可授项清单来源（判定标识是否为独立可授权项）
     */
    public function __construct(AdminMenuService $menuService)
    {
        $this->menuService = $menuService;
    }

    /**
     * 判断指定管理员是否可访问指定后台模块。
     *
     * 超级管理员可访问维护入口。普通管理员的维护权限单独限制，自定义角色按 action_list 判定：
     *   1. 精确命中白名单 → 放行；
     *   2. 当前标识本身是独立可授项（{@see AdminMenuService::grantableNames()}）但未勾选 → 拒绝，
     *      不继承父模块（保证栏目模块 `m_category` 与 `m` 分开授权的语义）；
     *   3. 当前标识被某个组合权限键隐式覆盖（{@see AdminMenuService::implicitGrants()}）且该键
     *      已勾选 → 放行（如勾选 `site_home` 连带放行 `show` / `data`）；
     *   4. 非可授项子资源 → 回退声明给出的父模块（$parentModule）校验。
     * manager 模块的「编辑 / 更新自身资料」单独放行。
     *
     * 目标管理员 ID 与父模块由调用方（PermissionMiddleware）从 Request 取好显式传入；
     * 本类内部不读 Request。
     *
     * @param array $admin 管理员上下文（含 type / action_list / admin_id）
     * @param string $cur 当前路由 module（如 book_blacklist / product_category）
     * @param string $action 当前路由 action
     * @param int $targetId 当前请求 URL 中携带的目标管理员 ID（manager 自编辑判定使用），无则传 0
     * @param string $parentModule 声明给出的父模块（子资源继承用），无则传空串
     * @return bool
     */
    public function canAccess(array $admin, $cur, $action, $targetId = 0, $parentModule = '')
    {
        $role = isset($admin['action_list']) ? $admin['action_list'] : '';
        if ($role === 'ALL') {
            return true;
        }
        if ($cur === 'manager') {
            return $action === 'log' || $this->isManagerSelfEdit($admin, $cur, $action, (int) $targetId);
        }
        if ($cur === 'backup' || $cur === 'upgrade'
            || ($cur === 'cloud' && (in_array($action, array('index', 'update', 'offline', 'open_update', 'close_update'), true)
                || strpos($action, 'snapshot') === 0))) {
            return false;
        }
        if ($role === 'ADMIN') {
            return true;
        }

        if (!$cur) {
            return false;
        }

        $actionList = isset($admin['action_list']) && $admin['action_list'] !== ''
            ? explode(',', $admin['action_list'])
            : array();

        if (in_array($cur, $actionList)) {
            return true;
        }

        if ($this->isGrantable($cur)) {
            return false;
        }

        $implicit = $this->menuService->implicitGrants();
        if (isset($implicit[$cur]) && in_array($implicit[$cur], $actionList)) {
            return true;
        }

        if ($parentModule !== '' && $parentModule !== $cur && in_array($parentModule, $actionList)) {
            return true;
        }

        return false;
    }

    /**
     * 判定某标识是否为权限池中的独立可授项（分类 / 内容分开授权的语义载体）。
     *
     * @param string $name
     * @return bool
     */
    private function isGrantable($name)
    {
        return in_array((string) $name, $this->menuService->grantableNames(), true);
    }

    /**
     * manager 模块编辑自身资料放行（仅本人 id）。
     *
     * @param array $admin
     * @param string $cur
     * @param string $action
     * @param int $targetId 调用方传入的目标管理员 ID
     * @return bool
     */
    public function isManagerSelfEdit(array $admin, $cur, $action, $targetId = 0)
    {
        if ($cur !== 'manager') {
            return false;
        }
        if ($action !== 'edit' && $action !== 'update') {
            return false;
        }

        $currentAdminId = isset($admin['admin_id']) ? (int) $admin['admin_id'] : 0;
        if ($currentAdminId < 1) {
            return false;
        }

        $targetAdminId = (int) $targetId;
        if ($targetAdminId < 1) {
            return false;
        }

        return $targetAdminId === $currentAdminId;
    }
}
