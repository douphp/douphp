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

namespace Dou\Admin\Service\Workspace;

use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Service\BaseService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台「更新角标」数据构建（顶层 Smarty 变量 $unum）。
 *
 * 数据源：site.update_number（序列化数组），由云中心 refreshUpdateNumber 落库。
 * 当 site.close_update 为真时返回 null，调用方应据此跳过 Smarty assign。
 */
class UpdateBadgeBuilder extends BaseService
{
    /**
     */
    public function __construct()
    {
    }

    /**
     * 构建 $unum 数组；关闭检测时返回 null。
     *
     * @return array|null
     */
    public function build()
    {
        if (Config::get('site.close_update', false)) {
            return null;
        }

        $raw = Config::get('site.update_number', '');
        $number = is_string($raw) ? unserialize($raw) : false;
        if (!is_array($number)) {
            $number = array();
        }

        return $this->normalize($number);
    }

    /**
     * 用刚拿到的云端原始计数直接归一化为 $unum 结构。
     *
     * 供异步端点在写入 config 的同一请求内即时返回最新角标——此时 Config 尚未重载，
     * 不能走 build() 读落库值。
     *
     * @param array $number 云端 /connect 原始计数（update/patch/module/plugin/theme）
     * @return array
     */
    public function fromRaw(array $number)
    {
        return $this->normalize($number);
    }

    /**
     * 归一化计数：补齐默认键并计算 system 汇总值。
     *
     * system = 核心更新 + 补丁 + 模块 + 模板 + 插件，对应侧栏首页角标与首页「系统有更新」提示；
     * 插件另有自己的菜单角标（$unum.plugin），但同属扩展更新，需计入首页汇总。
     *
     * @param array $number
     * @return array
     */
    private function normalize(array $number)
    {
        $number = array_merge(
            array(
                'update' => 0,
                'patch' => 0,
                'module' => 0,
                'theme' => 0,
                'plugin' => 0,
                'miniprogram' => 0,
            ),
            $number
        );
        $admin = auth('admin')->user();
        if (!isset($admin['action_list']) || $admin['action_list'] !== 'ALL') {
            $number['update'] = 0;
            $number['patch'] = 0;
            $number['system'] = 0;
            return $number;
        }
        $number['system'] = (int) $number['update'] + (int) $number['patch'] + (int) $number['module'] + (int) $number['theme'] + (int) $number['plugin'];

        return $number;
    }
}
