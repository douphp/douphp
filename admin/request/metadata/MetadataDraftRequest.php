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

namespace Dou\Admin\Request\Metadata;

use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 扩展字段抽屉草稿附件上传/释放请求。
 */
class MetadataDraftRequest extends FormRequest
{
    /**
     * @return array
     */
    public function rules()
    {
        return array(
            'module' => 'required|alpha_dash',
            'slug' => 'alpha_dash',
            'number' => '',
            'token' => '',
            // 抽屉所属语言包：非空时图片/附件落入 images/{pack}/ 目录
            'language_pack' => 'alpha_dash',
        );
    }
}
