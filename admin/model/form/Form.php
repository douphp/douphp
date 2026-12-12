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

use Dou\Admin\Model\Concerns\PurgesRelatedOnDelete;
use Dou\Core\Orm\Model;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 表单主表（form）
 */
class Form extends Model
{
    use PurgesRelatedOnDelete;

    /** @var string */
    protected $table = 'form';

    /** @var string */
    protected $primary = 'id';

    /** @var array */
    protected $casts = array(
        'id' => 'int',
        'captcha' => 'int',
        'require_login' => 'int',
        'spam_limit' => 'int',
        'status' => 'int',
        'sort' => 'int',
        'created_at' => 'datetime:Y-m-d H:i:s',
    );

    /**
     * 允许批量写入的字段白名单。
     *
     * @var array
     */
    protected $fillable = array(
        'name',
        'slug',
        'content',
        'success_message',
        'success_url',
        'captcha',
        'require_login',
        'spam_limit',
        'notify_email',
        'status',
        'sort',
        'created_at',
    );
}
