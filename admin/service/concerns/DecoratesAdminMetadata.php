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

namespace Dou\Admin\Service\Concerns;

use Dou\Core\Service\Metadata\MetadataService;
use Dou\Core\Service\Metadata\MetadataValues;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台列表：默认语言 metadata 装饰与列定义返回。
 */
trait DecoratesAdminMetadata
{
    /**
     * @param string $module
     * @param array $rows
     * @return array 启用的字段定义（供视图决定是否渲染列）
     */
    protected function decorateAdminMetadataRows($module, array &$rows)
    {
        MetadataValues::decorateRows($module, $rows, 'default');

        return array_values(MetadataService::instance()->schema($module));
    }
}
