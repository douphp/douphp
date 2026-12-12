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

namespace Dou\Admin\Service\Cloud;

use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Service\BaseService;
use Dou\Core\Service\Upgrade\ModuleVersionStore;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 云端扩展状态载荷与更新时间服务。
 */
class UpdateStateService extends BaseService
{
    /**
     * 云端/更新用的站点侧序列化载荷（urlencode(serialize(...))）。
     *
     * @param string $type 子类型：theme、module、miniprogram、plugin 等；空为全部 update_date
     * @return string
     */
    public function localSitePayload($type = '')
    {
        $updateDate = unserialize(Config::get('site.update_date', ''));
        $cloudAccount = CloudService::loadCloudAccount();

        if ($type) {
            $localSite = isset($updateDate[$type]) ? $updateDate[$type] : array();

            if ($type === 'theme') {
                $localSite = $this->existingExtensionRecords($localSite, 'theme');
                $localSite['module'] = isset($updateDate['module']) ? $updateDate['module'] : array();
            } elseif ($type === 'plugin') {
                $localSite = $this->existingExtensionRecords($localSite, 'plugin');
            }
        } else {
            $localSite = is_array($updateDate) ? $updateDate : array();
            if (isset($localSite['theme'])) {
                $localSite['theme'] = $this->existingExtensionRecords($localSite['theme'], 'theme');
            }
            if (isset($localSite['plugin'])) {
                $localSite['plugin'] = $this->existingExtensionRecords($localSite['plugin'], 'plugin');
            }
        }

        $localSite['cloud_account'] = array(
            'user' => isset($cloudAccount['user']) ? $cloudAccount['user'] : '',
            'password' => isset($cloudAccount['password']) ? $cloudAccount['password'] : '',
        );
        $localSite['url'] = ROOT_URL;
        $localSite['system_sign'] = SYSTEM_SIGN;

        return urlencode(serialize($localSite));
    }

    /**
     * 云端/更新用的系统环境序列化载荷（urlencode(serialize(...))）。
     *
     * @return string
     */
    public function localSystemPayload()
    {
        $updateDate = Config::get('site.update_date', '') !== '' ? unserialize(Config::get('site.update_date', '')) : array();
        if (!is_array($updateDate)) {
            $updateDate = array();
        }

        $systemInfo = isset($updateDate['system']) && is_array($updateDate['system']) ? $updateDate['system'] : array();

        $system = array(
            'ver' => Config::get('site.douphp_version', ''),
            'update' => isset($systemInfo['update']) ? $systemInfo['update'] : 0,
            'patch' => isset($systemInfo['patch']) ? $systemInfo['patch'] : 0,
            'lang' => Config::get('site.language.default', ''),
            'php_ver' => PHP_VERSION,
            'mysql_ver' => DB::version(),
            'os' => PHP_OS,
            'web_server' => isset($_SERVER['SERVER_SOFTWARE']) ? $_SERVER['SERVER_SOFTWARE'] : '',
            'charset' => strtoupper(DOU_CHARSET),
            'template' => Config::get('site.site_theme', ''),
            'url' => ROOT_URL,
            'ip' => isset($_SERVER['SERVER_ADDR']) ? $_SERVER['SERVER_ADDR'] : '',
            'system_sign' => SYSTEM_SIGN,
        );

        return urlencode(serialize($system));
    }

    /**
     * 写入扩展/系统更新日期。
     *
     * @param string $type 扩展类型（theme|module|plugin|miniprogram|system）
     * @param string $cloudId 云端资源 id（system 类型时为版本字符串）
     * @param bool $del 是否删除该记录
     * @param string $mode 系统模式（仅 type=system 时区分 update / patch）
     * @return void
     */
    public function changeUpdateDate($type, $cloudId, $del = false, $mode = '')
    {
        $raw = DB::table('config')->where('name', 'update_date')->value('value');
        $updateDate = $raw !== '' ? unserialize($raw) : array();
        if (!is_array($updateDate)) {
            $updateDate = array();
        }

        if ($del) {
            unset($updateDate[$type][$cloudId]);
        } else {
            if ($type === 'system') {
                $date = substr(trim($cloudId), -8);
                $updateDate['system'][$mode] = $date;
            } else {
                $updateDate[$type][$cloudId] = date('Ymd', time());
            }
        }

        DB::table('config')
            ->where('name', 'update_date')
            ->update(array('value' => serialize($updateDate)));
    }

    /**
     * 清理目录已不存在的扩展安装记录。
     *
     * 目录是「已安装」的唯一事实来源：用户手工删除 theme/<slug>/ 或 plugin/<slug>/ 后，
     * 残留的 update_date 记录会让云端继续按已安装 / 待更新处理。
     *
     * @param string $type theme|plugin
     * @return void
     */
    public function pruneMissingExtensionRecords($type)
    {
        if ($type !== 'theme' && $type !== 'plugin') {
            return;
        }

        $raw = DB::table('config')->where('name', 'update_date')->value('value');
        if (!is_string($raw) || $raw === '') {
            return;
        }

        $map = @unserialize($raw);
        if (!is_array($map) || !isset($map[$type]) || !is_array($map[$type])) {
            return;
        }

        $kept = $this->existingExtensionRecords($map[$type], $type);
        if (count($kept) === count($map[$type])) {
            return;
        }

        $map[$type] = $kept;
        $serialized = serialize($map);
        DB::table('config')
            ->where('name', 'update_date')
            ->update(array('value' => $serialized));

        // 同请求内 Config 为启动时快照：同步最新账本，避免后续 localsite 仍带旧记录
        Config::set('site.update_date', $serialized);
    }

    /**
     * 过滤目录已不存在的扩展记录。
     *
     * @param mixed  $records 扩展账本（slug => 日期）
     * @param string $type    theme|plugin
     * @return array
     */
    private function existingExtensionRecords($records, $type)
    {
        if (!is_array($records)) {
            return array();
        }

        if ($type === 'plugin') {
            $root = defined('PLUGIN_PATH') ? rtrim((string) PLUGIN_PATH, '/\\') . '/' : ROOT_PATH . 'plugin/';
        } else {
            $root = ROOT_PATH . 'theme/';
        }

        foreach (array_keys($records) as $slug) {
            if (!is_dir($root . $slug)) {
                unset($records[$slug]);
            }
        }

        return $records;
    }

    /**
     * 记录模块包版本（T6）：dou_config.module_version 行 = 序列化 map（模块标识 => 包版本）。
     *
     * 用途：模块升级载荷读已装版本做「相等短路 / 降级拒绝」，成功后写新版本；
     * 行不存在（老站首跳）时自动 INSERT。
     *
     * @param string $moduleId 模块标识
     * @param string $version 包版本（打包日 Ymd）
     * @return void
     */
    public function recordModuleVersion($moduleId, $version)
    {
        $store = new ModuleVersionStore();
        $store->record($moduleId, $version);
    }

    /**
     * 移除模块包版本记录（T6：模块卸载 / clearModule 清理时调用）。
     *
     * @param string $moduleId
     * @return void
     */
    public function removeModuleVersion($moduleId)
    {
        $store = new ModuleVersionStore();
        $store->remove($moduleId);
    }

    /**
     * 读取模块升级前的版本账本快照（module_version + update_date）。
     *
     * 模块还原点不再整表备份 config，创建快照时先把这两个键固化到 manifest，
     * 还原收尾时由 {@see restoreModuleState()} 精确写回。
     *
     * @param string $moduleId 模块标识（dou_config.module_version 的键）
     * @param string $cloudId 云端资源 id（dou_config.update_date.module 的键）
     * @return array array('module_id','cloud_id','version','update_date')；缺失值均为空串
     */
    public function moduleSnapshotState($moduleId, $cloudId)
    {
        $moduleId = (string) $moduleId;
        $cloudId = (string) $cloudId;
        $state = array(
            'module_id' => $moduleId,
            'cloud_id' => $cloudId,
            'version' => '',
            'update_date' => '',
        );

        $store = new ModuleVersionStore();
        $state['version'] = $store->get($moduleId);

        $raw = DB::table('config')->where('name', 'update_date')->value('value');
        $map = (is_string($raw) && $raw !== '') ? @unserialize($raw) : array();
        if (is_array($map) && $cloudId !== ''
            && isset($map['module']) && is_array($map['module'])
            && isset($map['module'][$cloudId])) {
            $state['update_date'] = (string) $map['module'][$cloudId];
        }

        return $state;
    }

    /**
     * 还原模块升级前的版本账本：精确写回 / 删除对应键，保留其它模块与其它 type。
     *
     * 空串表示「升级前键不存在」；键存在但值为空的场景不在版本账本语义内。
     *
     * @param array $state {@see moduleSnapshotState()} 的返回值
     * @return void
     */
    public function restoreModuleState(array $state)
    {
        $moduleId = isset($state['module_id']) ? (string) $state['module_id'] : '';
        $cloudId = isset($state['cloud_id']) ? (string) $state['cloud_id'] : '';
        $version = isset($state['version']) ? (string) $state['version'] : '';
        $updateDate = isset($state['update_date']) ? (string) $state['update_date'] : '';

        if ($moduleId !== '') {
            $store = new ModuleVersionStore();
            if ($version === '') {
                $store->remove($moduleId);
            } else {
                $store->record($moduleId, $version);
            }
        }

        if ($cloudId !== '') {
            $raw = DB::table('config')->where('name', 'update_date')->value('value');
            if (is_string($raw) && $raw !== '') {
                $map = @unserialize($raw);
                if (!is_array($map)) {
                    $map = array();
                }

                if ($updateDate === '') {
                    if (isset($map['module']) && is_array($map['module'])) {
                        unset($map['module'][$cloudId]);
                        if (empty($map['module'])) {
                            unset($map['module']);
                        }
                    }
                } else {
                    if (!isset($map['module']) || !is_array($map['module'])) {
                        $map['module'] = array();
                    }
                    $map['module'][$cloudId] = $updateDate;
                }

                DB::table('config')
                    ->where('name', 'update_date')
                    ->update(array('value' => serialize($map)));
            }
        }
    }
}
