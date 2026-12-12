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

namespace Dou\Admin\Request\Cloud;

use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 云端账号保存表单（accountPost 场景）。
 *
 * 字段白名单：cloud_user / cloud_password；
 * 邮箱或手机号格式校验（OR 逻辑）保留在 {@see \Dou\Admin\Service\Cloud\CloudService::saveCloudAccount()}
 * 中进行，本类只负责字段过滤与必填校验。
 */
class AccountFormRequest extends FormRequest
{
    /**
     * @return array
     */
    public function rules()
    {
        return array(
            'cloud_user' => 'required|max:100',
            'cloud_password' => 'required|max:60',
        );
    }
}
