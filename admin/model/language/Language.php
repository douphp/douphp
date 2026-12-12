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

namespace Dou\Admin\Model\Language;

use Dou\Core\Model\Concerns\HasDistinctValues;
use Dou\Core\Orm\Model;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台语言数据模型
 */
class Language extends Model
{
    use HasDistinctValues;

    protected $table = 'language';
    protected $primary = 'id';

    /**
     * 允许批量写入的字段白名单。
     *
     * @var array
     */
    protected $fillable = array(
        'name',
        'language_pack',
        'currency_code',
        'currency_rate',
        'currency_decimal',
        'site_name',
        'site_title',
        'site_keywords',
        'site_description',
        'site_logo',
        'address',
        'tel',
        'fax',
        'email',
        'sort',
    );
}
