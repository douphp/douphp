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

namespace Dou\Admin\Service\Index;

use Dou\Admin\Service\Authorization\AdminGate;
use Dou\Admin\Service\Cache\CacheClearService;
use Dou\Admin\Service\Manager\ManagerService;
use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Service\Admin\AdminLogAction;
use Dou\Core\Service\BaseService;
use Dou\Core\Service\Snapshot\SnapshotRepository;
use Dou\Core\Service\System\AdminDirRelocationService;
use Dou\Core\Support\Arr;
use Dou\Core\Support\FileHelper;
use Dou\Core\Web\Http\Client;
use Dou\Core\Web\Http\CloudApi;
use Dou\Core\Web\I18n\JsLangExporter;
use Dou\Core\Web\Manifest\ManifestCacheGeneration;
use Dou\Core\Web\Routing\JsRouteExporter;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台控制台首页数据（IndexController）。
 */
class IndexService extends BaseService
{
    /** @var CacheClearService */
    private $cacheClear;

    /**
     * @param CacheClearService $cacheClear
     */
    public function __construct(CacheClearService $cacheClear)
    {
        $this->cacheClear = $cacheClear;
    }

    /**
     * @return void
     */
    public function clearAllCache()
    {
        ManifestCacheGeneration::bump();
        $this->cacheClear->clearCache(STORAGE_PATH . 'cache/template');
        JsRouteExporter::clearCachedManifests();
        JsLangExporter::clearCachedLangScripts();
    }

    /**
     * 站点网址未写入 config 时，用当前 ROOT_URL 更新 domain
     *
     * @return void
     */
    public function syncEmptyConfigDomainToRootUrl()
    {
        if (empty(Config::get('site.domain', ''))) {
            DB::table('config')->where('name', 'domain')->update(array('value' => ROOT_URL));
        }
    }

    /**
     * 配置的站点网址与当前访问 ROOT_URL 不一致时提示设置
     *
     * @return bool
     */
    public function shouldCueSetDomainFromConfig()
    {
        return !empty(Config::get('site.domain', '')) && rtrim((string) Config::get('site.domain', ''), '/') !== rtrim(ROOT_URL, '/');
    }

    /**
     * 后台首页系统信息
     *
     * @return array
     */
    public function buildSysInfo()
    {
        $warning = array();
        if (FileHelper::permission(ROOT_PATH . 'install') != 'no_exist') {
            $warning[] = lang('warning_install_exists');
        }
        if (FileHelper::permission(ROOT_PATH . 'upgrade') != 'no_exist') {
            $warning[] = lang('warning_upgrade_exists');
        }
        // 还原流程（含模块失败自动回滚）中断时，站点会停留在维护模式：横幅提示并给出恢复入口
        try {
            if (class_exists('Dou\\Admin\\Service\\Backup\\MaintenanceModeService')
                && (new \Dou\Admin\Service\Backup\MaintenanceModeService(ROOT_PATH))->isActive()) {
                $warning[] = lang('warning_restore_maintenance');
            }
        } catch (\Exception $e) {
            // 状态探测失败不影响首页渲染
        } catch (\Throwable $e) {
            // PHP 7+ 的 \Error 同样忽略
        }
        AdminDirRelocationService::removeExpired();

        $check_dirs = array(
            STORAGE_PATH . 'cache/template',
            STORAGE_PATH,
            ROOT_PATH . 'images',
        );
        foreach ($check_dirs as $dir) {
            if (!is_dir($dir)) {
                $warning[] = $dir . ' not found';
            } elseif (!is_writable($dir)) {
                $warning[] = $dir . ' not writable';
            }
        }

        $warning = array_values(array_filter($warning));

        $build_date = '';
        if (!empty(Config::get('site.build_date', 0))) {
            $build_date = date('Y-m-d', (int) Config::get('site.build_date', 0));
        } else {
            // 安装锁三级回退（新→旧），取优先存在者的修改时间
            foreach (array(STORAGE_PATH . 'state/install.lock', STORAGE_PATH . 'install.lock', ROOT_PATH . 'data/install.lock') as $install_lock) {
                if (file_exists($install_lock)) {
                    $build_date = date('Y-m-d', filemtime($install_lock));
                    break;
                }
            }
        }

        $update = '';
        $patch = '';
        if (!empty(Config::get('site.update_date', ''))) {
            $update_date = @unserialize(Config::get('site.update_date', ''));
            if (is_array($update_date) && isset($update_date['system']) && is_array($update_date['system'])) {
                $update = isset($update_date['system']['update']) ? $update_date['system']['update'] : '';
                $patch = isset($update_date['system']['patch']) ? $update_date['system']['patch'] : '';
            }
        }

        $logo = '';
        if (!empty(Config::get('site.site_theme', '')) && Config::get('site.site_logo', '') !== '') {
            $logo = ROOT_URL . 'theme/' . Config::get('site.site_theme', '') . '/images/' . Config::get('site.site_logo', '');
        }

        return array(
            'folder_exists' => $warning,
            'count_module' => $this->buildModuleCounts(),
            'charset' => strtoupper(DOU_CHARSET),
            'build_date' => $build_date,
            'update' => $update,
            'patch' => $patch,
            'logo' => $logo,
        ) + $this->buildServerInfo();
    }

    /**
     * 构建首页服务器信息。
     *
     * @param string|null $cloud_status 已检测的云服务状态，未传时读取缓存
     * @return array
     */
    public function buildServerInfo($cloud_status = null)
    {
        $yes = lang('yes', 'Yes');
        $no = lang('no', 'No');
        $cloud = $cloud_status === null ? $this->cloudConnectState() : array(
            'status' => $cloud_status,
            'text' => $this->cloudConnectText($cloud_status),
            'refresh' => false,
        );

        $timezone = function_exists('date_default_timezone_get')
            ? date_default_timezone_get()
            : (lang('no_timezone'));

        $safe_mode = @ini_get('safe_mode');
        $safe_mode_gid = @ini_get('safe_mode_gid');

        return array(
            'php_ver' => PHP_VERSION,
            'max_filesize' => ini_get('upload_max_filesize'),
            'gd' => extension_loaded('gd') ? $yes : $no,
            'zlib' => function_exists('gzclose') ? $yes : $no,
            'timezone' => $timezone,
            'socket' => function_exists('fsockopen') ? $yes : $no,
            'cloud_connect' => $cloud['text'],
            'cloud_connect_status' => $cloud['status'],
            'cloud_connect_refresh' => $cloud['refresh'],
            'mysql_ver' => DB::version(),
            'os' => PHP_OS,
            'ip' => Arr::get($_SERVER, 'SERVER_ADDR', ''),
            'web_server' => Arr::get($_SERVER, 'SERVER_SOFTWARE', ''),
            'safe_mode' => $safe_mode ? $yes : $no,
            'safe_mode_gid' => $safe_mode_gid ? $yes : $no,
        );
    }

    /**
     * 获取云服务连通状态，首页渲染时只读取上次检测结果。
     *
     * @param bool $refresh 是否检测过期或缺失的状态
     * @return array 云服务状态、展示文案及是否需要刷新
     */
    public function cloudConnectState($refresh = false)
    {
        $url = CloudApi::url(CloudApi::PATH_HEALTH);
        if ($url === '') {
            $state = array('status' => 'unset', 'refresh' => false);
        } else {
            $cacheFile = STORAGE_PATH . 'cache/cloud/connect_check.json';
            $target = hash('sha256', $url);
            $state = $this->readCloudConnectCache($cacheFile, $target);
            if ($refresh && $state['refresh']) {
                $state = $this->refreshCloudConnectCache($url, $cacheFile, $target, $state);
            }
        }

        $state['text'] = $this->cloudConnectText($state['status']);
        return $state;
    }

    /**
     * 返回当前后台语言的云服务状态文案。
     *
     * @param string $status 云服务连通状态
     * @return string 状态文案
     */
    private function cloudConnectText($status)
    {
        $labels = array(
            'ok' => 'cloud_connect_ok',
            'fail' => 'cloud_connect_fail',
            'unset' => 'cloud_connect_unconfigured',
            'pending' => 'cloud_connect_pending',
        );
        return lang(isset($labels[$status]) ? $labels[$status] : 'cloud_connect_fail');
    }

    /**
     * 读取当前云服务地址的检测结果，过期时仍可用于首屏展示。
     *
     * @param string $cacheFile 缓存文件路径
     * @param string $target 云服务探测地址的摘要
     * @return array 云服务状态及是否需要刷新
     */
    private function readCloudConnectCache($cacheFile, $target)
    {
        $cached = json_decode((string) @file_get_contents($cacheFile), true);
        if (isset($cached['target'], $cached['status'], $cached['checked_at']) && $cached['target'] === $target
            && in_array($cached['status'], array('ok', 'fail'), true) && is_int($cached['checked_at'])
        ) {
            return array('status' => $cached['status'], 'refresh' => time() - $cached['checked_at'] >= 600);
        }

        return array('status' => 'pending', 'refresh' => true);
    }

    /**
     * 为过期或缺失的状态发起一次云服务探测，并发请求沿用已有结果。
     *
     * @param string $url 云服务探测地址
     * @param string $cacheFile 缓存文件路径
     * @param string $target 云服务探测地址的摘要
     * @param array $state 进入刷新前读取的状态
     * @return array 云服务状态及是否需要刷新
     */
    private function refreshCloudConnectCache($url, $cacheFile, $target, array $state)
    {
        if (!is_dir(dirname($cacheFile))) {
            @mkdir(dirname($cacheFile), 0777, true);
        }
        $lockDir = STORAGE_PATH . 'state/cloud/';
        if (!is_dir($lockDir) && !@mkdir($lockDir, 0777, true) && !is_dir($lockDir)) {
            return $state;
        }
        $lock = @fopen($lockDir . 'connect_check.lock', 'c');
        if (!$lock) {
            return $state;
        }

        try {
            if (!@flock($lock, LOCK_EX | LOCK_NB)) {
                return $state;
            }
            $state = $this->readCloudConnectCache($cacheFile, $target);
            if (!$state['refresh']) {
                return $state;
            }

            $meta = Client::request('GET', $url, array(), array(), array(
                'connect_timeout' => 3,
                'timeout' => 5,
                'return_meta' => true,
            ));
            $status = isset($meta['errno'], $meta['http_code']) && (int) $meta['errno'] === 0 && (int) $meta['http_code'] === 200 ? 'ok' : 'fail';
            $cached = array('target' => $target, 'status' => $status, 'checked_at' => time());
            @file_put_contents($cacheFile, json_encode($cached), LOCK_EX);
            return array('status' => $status, 'refresh' => false);
        } finally {
            fclose($lock);
        }
    }

    /**
     * 获取最近四条管理员日志，非超级管理员仅看本人。
     *
     * @param string $action 限定日志类型，留空时查询全部操作
     * @return array
     */
    public function getRecentAdminLogs($action = '')
    {
        $admin = auth('admin')->user();
        $filter_admin_id = 0;
        if (!isset($admin['action_list']) || $admin['action_list'] !== 'ALL') {
            $filter_admin_id = isset($admin['admin_id']) ? (int) $admin['admin_id'] : (int) auth('admin')->id();
            if ($filter_admin_id <= 0) {
                return array();
            }
        }

        $logs = $this->getAdminLog($filter_admin_id, 4, $action);
        return is_array($logs) ? $logs : array();
    }

    /**
     * 获取管理员操作日志列表
     *
     * @param string $admin_id
     * @param string $num
     * @param string $action 日志类型
     * @return array
     */
    private function getAdminLog($admin_id, $num, $action)
    {
        $query = \Dou\Admin\Model\Manager\ManagerAdminLog::query();
        if ($admin_id) {
            $query->where('admin_id', $admin_id);
        }
        if ($action !== '') {
            $query->where('action', $action);
        }
        $query->order('id DESC');
        if ($num) {
            $query->limit($num);
        }

        return ManagerService::renderAdminLogRows($query->get());
    }

    /**
     * 首页备份区块：数据库备份 + 最近还原点合并为统一行列表。
     *
     * 还原点与用户主动执行的数据库备份定位不同（前者是升级应急回退），
     * 但同属「可恢复的数据」在首页合并展示；完整还原点列表在还原点页。
     *
     * @return array Smarty assign 用 backup 结构（rows / msg / light / back_url / show_snapshots）
     */
    public function buildBackupAssign()
    {
        $backup_files = array_merge(
            (array) glob(STORAGE_PATH . 'backup/*.sql'),
            (array) glob(STORAGE_PATH . 'backup/*.zip')
        );

        $backup = array(
            'msg' => lang('backup_action_cue_never'),
            'light' => true,
            'back_url' => route('admin.index'),
        );
        $rows = array();

        if ($backup_files && count($backup_files) > 0) {
            $backup = $this->buildBackupSummary($backup_files);
            if (!empty($backup['new'])) {
                $new = $backup['new'];
                $rows[] = array(
                    'label' => lang('backup_new'),
                    'title' => $new['filename'],
                    'maketime' => $new['maketime'],
                    'filesize' => $new['filesize'],
                    'timestamp' => (int) strtotime($new['maketime']),
                    'url' => '',
                );
            }
            // 只有一个备份时 new 与 old 相同，不重复展示
            if (!empty($backup['old']) && $backup['old']['filename'] !== $backup['new']['filename']) {
                $old = $backup['old'];
                $rows[] = array(
                    'label' => lang('backup_old'),
                    'title' => $old['filename'],
                    'maketime' => $old['maketime'],
                    'filesize' => $old['filesize'],
                    'timestamp' => (int) strtotime($old['maketime']),
                    'url' => '',
                );
            }
        }

        $showSnapshots = app(AdminGate::class)->canAccess((array) auth('admin')->user(), 'cloud', 'snapshot');
        if ($showSnapshots) {
            // 还原点：最近 3 个（跨 scope），用 manifest 估算大小，不递归扫描目录
            $snapshotUrl = route('admin.cloud.snapshot');
            $repository = new SnapshotRepository(ROOT_PATH);
            foreach (array_slice($repository->all(false), 0, 3) as $row) {
                $manifest = $row['manifest'];
                $scope = isset($manifest['scope']) ? (string) $manifest['scope'] : '';
                if ($scope === 'system') {
                    $label = lang('snapshot_group_system');
                } elseif ($scope === 'module') {
                    $label = lang('snapshot_group_module');
                } else {
                    $label = lang('snapshot_group_extend');
                }
                $rows[] = array(
                    'label' => $label,
                    'title' => !empty($manifest['title']) ? (string) $manifest['title'] : $row['name'],
                    'maketime' => date('Y-m-d H:i:s', (int) $row['created_at']),
                    'filesize' => $this->formatBytes($row['total_size']),
                    'timestamp' => (int) $row['created_at'],
                    'url' => $snapshotUrl,
                );
            }
        }

        usort($rows, function ($a, $b) {
            if ($a['timestamp'] === $b['timestamp']) {
                return 0;
            }

            return $b['timestamp'] - $a['timestamp'];
        });
        $backup['rows'] = $rows;
        $backup['show_snapshots'] = $showSnapshots;

        return $backup;
    }

    /**
     * 字节数格式化（展示用）。
     *
     * @param int $bytes
     * @return string
     */
    private function formatBytes($bytes)
    {
        $bytes = (int) $bytes;
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }

    /**
     * @return void
     */
    public function deleteInstallDirectory()
    {
        $install_path = ROOT_PATH . 'install';
        if (!is_dir($install_path)) {
            return;
        }
        FileHelper::delDir($install_path);
        audit()->writeAdminLog((int) auth('admin')->id(), AdminLogAction::DELETE, 1, 'install_dir');
    }

    /**
     * 关闭控制台「快速开始」标记文件
     *
     * @return void
     */
    public function clearQuickStartFlag()
    {
        // 新旧两处候选全部清理
        foreach (array(STORAGE_PATH . 'state/quick.start.dou', STORAGE_PATH . 'quick.start.dou') as $path) {
            if (file_exists($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * 读取后台首页快捷入口 storage/state/quick.start.dou（兼容旧位 storage/quick.start.dou）。
     *
     * @return array
     */
    public function buildQuickStartItems()
    {
        $quick_start = array();
        $file = '';
        foreach (array(STORAGE_PATH . 'state/quick.start.dou', STORAGE_PATH . 'quick.start.dou') as $candidate) {
            if (file_exists($candidate)) {
                $file = $candidate;
                break;
            }
        }
        if ($file !== '') {
            $content = file($file);
            foreach ((array) $content as $line) {
                $line = trim($line);
                if (strpos($line, '|') !== false) {
                    $arr = explode('|', $line);
                    $quick_start[] = array(
                        'text' => isset($arr[0]) ? $arr[0] : '',
                        'link' => isset($arr[1]) ? $arr[1] : '',
                        'target' => isset($arr[2]) ? $arr[2] : '',
                    );
                }
            }

            return $quick_start;
        }

        return $quick_start;
    }

    /**
     * 控制台系统信息区：各业务表条目数摘要。
     *
     * @return array
     */
    private function buildModuleCounts()
    {
        $rows = array();

        if (DB::tableExist('page')) {
            $rows[] = array(
                'name' => str_replace('列表', '', lang('page_list')) . lang('number'),
                'number' => DB::table('page')->count(),
            );
        }

        foreach ((array) Config::get('module.column_module') as $value) {
            if (!in_array($value, (array) Config::get('module.no_show_menu')) && DB::tableExist($value)) {
                $rows[] = array(
                    'name' => str_replace('列表', '', (lang($value) ? lang($value) : lang($value . '_category'))) . lang('number'),
                    'number' => DB::table($value)->count(),
                );
            }
        }

        foreach ((array) Config::get('module.single_module') as $value) {
            if (!in_array($value, (array) Config::get('module.no_show_menu')) && !in_array($value, (array) Config::get('system.admin_hidden_single', array()), true) && DB::tableExist($value)) {
                $rows[] = array(
                    'name' => lang($value) . lang('number'),
                    'number' => DB::table($value)->count(),
                );
            }
        }

        return $rows;
    }

    /**
     * 根据备份目录文件列表生成最新/最旧项与提示文案（供首页备份区块）。
     *
     * @param array $files glob 得到的完整路径列表
     * @return array
     */
    private function buildBackupSummary($files)
    {
        $infos = FileHelper::buildFileListByTime($files);

        if (is_array($infos)) {
            $backup['new'] = current($infos);
            $backup['old'] = end($infos);
            $over_day = floor((time() - strtotime($backup['new']['maketime'])) / (3600 * 24));
        }

        if (!isset($over_day)) {
            $backup['msg'] = lang('backup_action_cue_never');
            $backup['light'] = true;
        } elseif ($over_day == 0) {
            $backup['msg'] = lang('backup_action_cue_today');
        } elseif ($over_day > 30) {
            $backup['msg'] = lang('backup_action_cue_overday_a') . $over_day . lang('backup_action_cue_overday_b');
            $backup['light'] = true;
        } else {
            $backup['msg'] = $over_day . lang('backup_action_cue_day');
        }

        if (!isset($backup['light'])) {
            $backup['light'] = false;
        }

        $backup['back_url'] = route('admin.index');

        return $backup;
    }
}
