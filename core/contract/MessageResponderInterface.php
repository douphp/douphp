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

namespace Dou\Core\Contract;

use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 三端通用「提示页 + 跳转」契约。
 *
 * 端实现：
 * - 前台 {@see \Dou\Front\Http\FrontMessageResponder} → 渲染 dou_msg.dwt
 * - 后台 {@see \Dou\Admin\Http\AdminMessageResponder}  → 渲染 dou_msg.htm
 *
 * 签名以后台实现为超集（admin 全部位置参数 + 前台需要的子集），
 * 前台实现忽略 $out / $check / $btnValue。
 *
 * 返回 {@see Response}；由调用方 `return ...` 上传至入口统一发送，
 * 或包入 {@see \Dou\Core\Web\Http\HttpResponseException} 短路到入口 catch
 * （Service 等无法 return 上去的位置使用）。
 */
interface MessageResponderInterface
{
    /**
     * 构造消息提示页响应（不发送、不终止）。
     *
     * @param string $text 提示文案；前台传 'page_wrong' 表示 404 类响应
     * @param string $url 跳转地址（空串表示无 URL）
     * @param string $out 后台样式标志（'out' 等）；前台忽略
     * @param int|string $time 倒计时秒数（接受字符串形态）
     * @param string $check 后台二次确认 URL；前台忽略
     * @param string $btnValue 后台确认按钮文本；前台忽略
     * @param string $checkMethod 后台二次确认表单的 HTTP 方法伪装值（如 'DELETE'）；空串走原生 POST；前台忽略
     * @return Response
     */
    public function respond($text = '', $url = '', $out = '', $time = 3, $check = '', $btnValue = '', $checkMethod = '');
}
