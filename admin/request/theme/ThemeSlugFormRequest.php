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

namespace Dou\Admin\Request\Theme;

use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 主题启用/删除等 GET 携带的 slug（与 {@see \Dou\Core\Support\Check::extendId()} 语义一致）。
 */
class ThemeSlugFormRequest extends FormRequest
{

    /**
     * 合并查询参数中的 slug，供 enable/delete 使用。
     *
     * @return array
     */
    protected function validationData()
    {
        $data = parent::validationData();
        $slug = '';
        if (request()) {
            $slug = trim((string) request()->input('slug', ''));
        }
        $data['slug'] = $slug;

        return $data;
    }

    /**
     * @return array
     */
    public function rules()
    {
        return array(
            'slug' => 'required|regex:/^[A-Za-z0-9-_.]+$/',
        );
    }
}
