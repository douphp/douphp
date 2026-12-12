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

namespace Dou\Admin\Request\Tool;

use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Web\Http\FormRequest;
use Dou\Core\Web\Validation\Validator;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台工具模块表单请求（scene=store：编辑器网址批量替换）。
 *
 * rules() 定义校验与 validated() 白名单；
 * 校验失败抛出 DomainException，store 场景附带返回编辑器网址替换页。
 */
class ToolFormRequest extends FormRequest
{
    /**
     * @return array
     */
    public function rules()
    {
        if ($this->scene !== 'store') {
            return array();
        }

        return array(
            'old_url' => 'required',
            'new_url' => 'required',
        );
    }

    /**
     * @return array
     */
    public function validated()
    {
        $rules = (array) $this->rules();
        $data = $this->validationData();

        $messages = array();
        if ($this->scene === 'store') {
            $messages['old_url.required'] = lang('tool_replace_url_old_cue');
            $messages['new_url.required'] = lang('tool_replace_url_new_cue');
        }

        try {
            $validator = new Validator(
                DB::getFacadeRoot(),
                lang_all(),
                request()->routeModule()
            );
            $validator->validate($data, $rules, $messages);
        } catch (DomainException $e) {
            if ($this->scene === 'store' && $e->getBackUrl() === '') {
                throw new DomainException(
                    $e->getMessage(),
                    route('admin.tool.replace_url'),
                    $e->getTimer(),
                    $e->getConfirmUrl(),
                    $e->hasErrors() ? $e->getErrors() : array()
                );
            }
            throw $e;
        }

        if (empty($rules)) {
            return array();
        }

        return array_intersect_key($data, $rules);
    }
}
