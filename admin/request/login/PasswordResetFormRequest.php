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
 * 后台找回密码 / 重置密码表单请求。
 *
 * action 为空时按 default 处理，与 login.htm 中找回密码表单的现有字段保持一致。
 */
class PasswordResetFormRequest extends FormRequest
{
    /**
     * 补齐默认 action，保证 validated() 返回稳定分支字段。
     *
     * @return array
     */
    protected function validationData()
    {
        $data = parent::validationData();
        $data['action'] = $this->currentAction($data);

        return $data;
    }

    /**
     * 按 action 分支定义校验与白名单。
     *
     * @return array
     */
    public function rules()
    {
        $action = $this->currentAction(request() ? (array) request()->post() : array());

        if ($action === 'reset') {
            return array(
                'action' => 'required|in:default,reset',
                'admin_id' => 'required|integer|min_value:1',
                'code' => 'required|regex:/\A[a-f0-9]{64}\z/',
                'password' => 'required',
                'password_confirm' => 'required|same:password',
                'token' => 'required',
            );
        }

        return array(
            'action' => 'required|in:default,reset',
            'username' => 'required|admin_account',
            'email' => 'required|email',
            'token' => 'required',
        );
    }

    /**
     * 当前提交动作。
     *
     * @param array $data
     * @return string
     */
    private function currentAction(array $data)
    {
        $action = isset($data['action']) ? trim((string) $data['action']) : '';
        if ($action === 'reset') {
            return 'reset';
        }

        return 'default';
    }
}
