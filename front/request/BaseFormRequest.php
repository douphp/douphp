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

namespace Dou\Front\Request;

use Dou\Core\Facade\DB;
use Dou\Core\Web\Http\FormRequest;
use Dou\Core\Web\Validation\Validator;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台 FormRequest 基类。
 *
 * 与 admin/api 的「按字段顺序首错即抛」语义不同，前台单次 POST 协议要求一次返回所有
 * 字段错误，由 dou.form.js 写回各字段的错误位；故所有前台 FormRequest 子类继承本类，
 * `validated()` 统一以 `collectAll=true` 调 Validator，把 errors 数组带回 DomainException。
 */
abstract class BaseFormRequest extends FormRequest
{
    /**
     * 收集全部字段校验错误，便于单次 POST 一次返回 errors。
     *
     * @return array
     */
    public function validated()
    {
        $rules = (array) $this->rules();
        $data = $this->validationData();

        $validator = new Validator(
            DB::getFacadeRoot(),
            lang_all(),
            request()->routeModule()
        );
        $validator->validate($data, $rules, array(), true);

        if (empty($rules)) {
            return array();
        }

        return array_intersect_key($data, $rules);
    }
}
