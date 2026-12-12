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

namespace Dou\Admin\Request\Language;

use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台语言请求校验（按场景复用）。
 *
 * 场景与控制器动作一一对应：
 * - store：新增
 * - update：编辑
 */
class LanguageFormRequest extends FormRequest
{
    /**
     * @return array
     */
    public function rules()
    {
        $rules = array(
            'name' => 'required',
            'language_pack' => 'required',
            'currency_code' => 'regex:/^([A-Z]{3})?$/',
            'currency_rate' => 'float',
            'currency_decimal' => 'integer',
            'site_name' => 'required',
            'site_title' => 'required',
            'site_keywords' => '',
            'site_description' => '',
            'address' => '',
            'tel' => '',
            'fax' => '',
            'email' => '',
            'sort' => 'integer',
            'mode' => '',
        );

        if ($this->scene === 'update') {
            $rules['language_id'] = 'required|integer|min_value:1';
        }

        return $rules;
    }
}
