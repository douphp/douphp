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

namespace Dou\Admin\Request\Page;

use Dou\Admin\Request\Concerns\HasMetadataRules;
use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 单页表单请求（按 store / update 场景复用）。
 *
 * 由 PageController::store / update 注入，scene 对应 store、update。
 */
class PageFormRequest extends FormRequest
{
    use HasMetadataRules;

    /**
     * 提供校验数据源（在父类 POST 数据基础上按场景补充字段）。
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
     * 表单规则；与 Page::$fillable 分工：这里为可接收与校验的输入，含不入库控制项。
     *
     * @return array
     */
    public function rules()
    {
        $rules = array(
            'name' => 'required',
            'slug' => 'required|alpha_dash|unique:page,slug',
            'parent_id' => 'integer',
            'mode' => 'required|in:editor,visualize',
            'content' => '',
            'keywords' => '',
            'description' => '',
            'content_remote_image_local' => 'boolean',
            'draft_token' => '',
        );

        if ($this->scene === 'store') {
            $rules['draft_token'] = 'required|max:64';
        }

        if ($this->scene === 'update') {
            $rules['id'] = 'required|integer|min_value:1';
            $rules['slug'] = 'required|alpha_dash|unique:page,slug,id';
        }

        return array_merge($rules, $this->metadataRules());
    }
}
