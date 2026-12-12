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

use Dou\Admin\Http\AdminMessageResponder;
use Dou\Core\Contract\MessageResponderInterface;
use Dou\Core\Foundation\Facade\StaticFacade;
use Dou\Core\Web\Http\Response;
use Dou\Front\Http\FrontMessageResponder;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * Message 静态门面：底层为容器中以 {@see MessageResponderInterface} 为 key 注册的端实现
 * （前台 {@see FrontMessageResponder} / 后台 {@see AdminMessageResponder} / API 走 NullMessageResponder）。
 *
 * 与 helper `message()` 等价。
 *
 * @method static Response respond(string $text = '', string $url = '', string $out = '', $time = 3, string $check = '', string $btnValue = '')
 */
class Message extends StaticFacade
{
    /**
     * 容器中以 MessageResponderInterface FQCN 为 key 注册。
     *
     * @return string
     */
    protected static function getAccessor()
    {
        return MessageResponderInterface::class;
    }
}
