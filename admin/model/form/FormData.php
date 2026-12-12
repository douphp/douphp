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

namespace Dou\Admin\Model\Form;

use Dou\Core\Orm\Model;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 表单提交数据（form_data）
 */
class FormData extends Model
{
    /** @var string */
    protected $table = 'form_data';

    /** @var string */
    protected $primary = 'id';

    /** @var array */
    protected $casts = array(
        'id' => 'int',
        'form_id' => 'int',
        'user_id' => 'int',
        'if_read' => 'int',
        'status' => 'int',
        'created_at' => 'datetime:Y-m-d H:i:s',
    );

    /** @var array */
    protected $fillable = array(
        'form_id',
        'data',
        'user_id',
        'ip',
        'source_url',
        'if_read',
        'status',
        'created_at',
    );
}
