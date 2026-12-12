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

namespace Dou\Admin\Request\Miniprogram;

use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 小程序系统参数（仅白名单字段进入 validated）
 *
 * 与 MiniprogramService::ensureMiniprogramParameters 插入的 name 集合保持一致。
 */
class MiniprogramSystemFormRequest extends FormRequest
{
    /**
     * @return array
     */
    public function rules()
    {
        return array(
            'miniprogram_appid' => 'max:500',
            'miniprogram_appsecret' => 'max:500',
            'miniprogram_pay_mch_id' => 'max:500',
            'miniprogram_pay_key' => 'max:500',
            'miniprogram_domain' => 'max:500',
        );
    }
}
