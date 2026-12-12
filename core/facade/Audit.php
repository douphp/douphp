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

namespace Dou\Core\Facade;

use Dou\Core\Foundation\Facade\StaticFacade;
use Dou\Core\Service\Audit\AuditService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * Audit 静态门面：底层为 {@see AuditService} 容器单例。
 *
 * 与 helper `audit()` 等价。
 *
 * @method static void writeUserLog($userId, $action, $result = 0, $details = '', $ip = null)
 * @method static bool writeBookLog($bookId, $action, $beforeStatus, $afterStatus, $remark = '', $operatorType = 'admin', $operatorId = 0, $ip = null, array $stats = array())
 * @method static void writeAdminLog($adminId, $action, $result = 0, $details = '', $module = '', $ip = null)
 */
class Audit extends StaticFacade
{
    /**
     * 容器中以 AuditService FQCN 为 key 注册。
     *
     * @return string
     */
    protected static function getAccessor()
    {
        return AuditService::class;
    }
}
