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

namespace Dou\Core\Web\Routing;

use Dou\Core\Facade\View;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * create / edit 表单提交目标装配器（front / admin 共用）。
 *
 * 仅资源条目（路由名形如 `module.sub.action`）参与：create 提交到 base.store（POST），
 * edit 提交到 base.update（PUT）。base 为命中路由名去掉末段动作。
 */
class FormTargetBinder
{
    /**
     * 把 form_action / form_method 写入视图引擎全局。
     *
     * @param string $action 命中动作（仅 create / edit 装配）
     * @param string $routeName 命中路由名
     * @param array $params 路径捕获的具名参数（edit 的成员 id）
     * @return void
     */
    public static function assign($action, $routeName, array $params)
    {
        if ($action !== 'create' && $action !== 'edit') {
            return;
        }

        $name = (string) $routeName;
        $dot = strrpos($name, '.');
        if ($dot === false) {
            return;
        }
        $base = substr($name, 0, $dot);

        if ($action === 'create') {
            View::assign('form_action', route($base . '.store'));
            View::assign('form_method', '');
            return;
        }

        View::assign('form_action', route($base . '.update', $params));
        View::assign('form_method', 'PUT');
    }
}
