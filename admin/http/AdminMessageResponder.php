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

namespace Dou\Admin\Http;

use Dou\Core\Contract\MessageResponderInterface;
use Dou\Core\Service\BaseService;
use Dou\Core\Support\Util;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台「提示页 + 跳转」实现。
 *
 * 完成 Smarty 装配后由 `view()` helper 构造 dou_msg.htm 的视图响应并返回。
 * 调用方 `return message()->respond(...)` 将其交由入口统一 send，
 * 或包入 {@see \Dou\Core\Web\Http\HttpResponseException} 短路到入口 catch。
 */
class AdminMessageResponder extends BaseService implements MessageResponderInterface
{
    /**
     * `respond($time)` 收到空字符串 / null 时的兜底秒数（与 interface 签名默认值同义）。
     */
    const DEFAULT_TIMEOUT_SECONDS = 3;

    /**
     */
    public function __construct()
    {
    }

    /**
     * 本实现额外约定：`$time` 接受空字符串 / null（与 service 数组「键缺省即默认」契约配套），
     * 入口归一化为 {@see self::DEFAULT_TIMEOUT_SECONDS}，避免 `<meta refresh content=""; URL=...">`
     * 被浏览器忽略导致 dou_msg.htm 卡死。
     *
     * @inheritDoc
     */
    public function respond($text = '', $url = '', $out = '', $time = 3, $check = '', $btnValue = '', $checkMethod = '')
    {
        if (!$text) {
            $text = lang('dou_msg_success');
        }
        if ($time === '' || $time === null) {
            $time = self::DEFAULT_TIMEOUT_SECONDS;
        }

        if ($text === 'page_wrong') {
            $text = lang('page_wrong');
            $cue = lang('dou_msg_page_wrong');
        } else {
            $cueTpl = lang('dou_msg_cue');
            $cue = preg_replace('/d%/Ums', (string) $time, $cueTpl);
        }

        $data = array(
            'ur_here' => lang('dou_msg'),
            'text' => $text,
            'msg_url' => Util::absolutizeEntryUrl((string) $url),
            'out' => $out,
            'time' => $time,
            'check' => Util::absolutizeEntryUrl((string) $check),
            'check_method' => $checkMethod,
            'btn_value' => $btnValue,
            'cue' => $cue,
        );

        return view('dou_msg.htm', $data, 200);
    }
}
