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

namespace Dou\Admin\Request\Login;

use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台登录表单请求。
 *
 * rules() 同时定义基础格式校验与 AdminLoginFlow::handle() 可接收字段白名单。
 */
class LoginFormRequest extends FormRequest
{
    /**
     * 登录提交规则。
     *
     * @return array
     */
    public function rules()
    {
        return array(
            'username' => 'required|admin_account',
            'password' => 'required',
            'captcha' => '',
            'remember' => 'boolean',
        );
    }
}
