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

namespace Dou\Admin\Request\Show;

use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台幻灯表单请求（store / update 场景）。
 *
 * 字段白名单与校验规则定义于此；持久化字段与 {@see \Dou\Admin\Model\Show\Show::$fillable} 对齐。
 */
class ShowFormRequest extends FormRequest
{
    /**
     * 合并校验数据源：更新场景下 id 可能在查询串中。
     *
     * @return array
     */
    protected function validationData()
    {
        $data = parent::validationData();

        if ($this->scene === 'update' && !isset($data['id']) && request()) {
            $data['id'] = request()->integer('id', 0);
        }

        return $data;
    }

    /**
     * @return array
     */
    public function rules()
    {
        $rules = array(
            'name' => 'required',
            'link' => '',
            'text' => '',
            // 内容形式：text / slots 二选一，保存时互斥清空
            'content_mode' => 'in:text,slots',
            'slot_key' => '',
            'slot_value' => '',
            'sort' => 'integer',
            // 主图删除标记：随主表单提交后由 Service 清空字段并回收旧图
            'image_delete' => '',
        );

        if ($this->scene === 'update') {
            $rules['id'] = 'required|integer|min_value:1';
        }

        return $rules;
    }
}
