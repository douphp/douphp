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

namespace Dou\Admin\Service\Tool;

use Dou\Admin\Model\Tool\Tool;
use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Service\BaseService;
use Dou\Core\Service\System\AdminDirRelocationService;
use Dou\Core\Support\FileHelper;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台杂项工具（`index.php?route=tool/...`）。
 *
 * 职责：目录可写检测、正文域批量换域名、后台目录更名、Ajax 布尔字段文案、编辑器切换、排序模式。
 */
class ToolService extends BaseService
{
    /**
     */
    public function __construct()
    {
    }

    /**
     * @return Tool
     */
    protected function toolModel()
    {
        return new Tool();
    }

    /**
     * 目录权限检测页数据。
     *
     * @return array 含键 writeable_list
     */
    public function buildDirectoryCheckData()
    {
        return array(
            'writeable_list' => $this->buildWriteableListRows(),
        );
    }

    /**
     * 关键目录读写检测结果（storage 运行时存储全目录 + 图片 / 模板目录），供环境自检页展示。
     *
     * storage 根及其全部子目录均要求可读写：部分子目录由功能在运行时按需生成，
     * 这里先确保必需目录存在，再按磁盘实况递归逐个检测，避免对缺失目录误报。
     *
     * @return array
     */
    protected function buildWriteableListRows()
    {
        $check_dirs = array();

        // 运行时存储：state 目录承载 admin_dir.php / cdkey.php 等运行时状态，先确保存在
        if (!is_dir(STORAGE_PATH . 'state')) {
            @mkdir(STORAGE_PATH . 'state', 0777, true);
        }

        $check_dirs[] = array(
            'note' => '运行时存储根目录，需要“读写权限”，如果权限不足将造成网站无法运行',
            'dir' => 'storage',
        );
        foreach ($this->collectStorageSubDirs(STORAGE_PATH) as $sub) {
            $check_dirs[] = array(
                'note' => '运行时存储子目录',
                'dir' => 'storage/' . $sub,
            );
        }

        $check_dirs[] = array(
            'note' => '图片目录.首页幻灯广告',
            'dir' => 'images/slide',
        );
        $check_dirs[] = array(
            'note' => '文件目录，需要“读写权限”，如果缺少写入权限，将无法上传产品图片、文章图片以及其他扩展模块图片上传（其它扩展模块不 会在这里做出提示，但如果出现问题，以此类推排除目录问题）',
            'dir' => 'images',
        );
        $check_dirs[] = array(
            'note' => '文件目录.文章',
            'dir' => 'images/article',
        );
        $check_dirs[] = array(
            'note' => '文件目录.产品',
            'dir' => 'images/product',
        );
        $check_dirs[] = array(
            'note' => '模板目录，需要“读写权限”，如果缺少写入权限，将无法在线下载模板',
            'dir' => 'theme',
        );

        $writeable_list = array();
        foreach ($check_dirs as $row) {
            $full_dir = ROOT_PATH . $row['dir'];
            $check_writeable = FileHelper::permission($full_dir);
            if ($check_writeable == 'write') {
                $status_text = lang('write');
                $class = 'write';
            } elseif ($check_writeable == 'no_write') {
                $status_text = lang('no_write');
                $class = 'noWrite';
            } else {
                $status_text = lang('not_exist');
                $class = 'noWrite';
            }

            $writeable_list[] = array(
                'note' => $row['note'],
                'dir' => $row['dir'],
                'status_text' => $status_text,
                'class' => $class,
            );
        }

        return $writeable_list;
    }

    /**
     * 递归收集目录下全部已存在的子目录（相对路径，/ 分隔，按名排序）。
     *
     * @param string $base 绝对路径（以 / 结尾）
     * @param string $prefix 递归时拼在返回值前的相对前缀
     * @return array 子目录相对路径列表（不含 $base 本身）
     */
    private function collectStorageSubDirs($base, $prefix = '')
    {
        $dirs = array();
        foreach ((array) glob($base . '*', GLOB_ONLYDIR | GLOB_NOSORT) as $entry) {
            $name = basename($entry);
            $rel = $prefix === '' ? $name : $prefix . '/' . $name;
            $dirs[] = $rel;
            $dirs = array_merge($dirs, $this->collectStorageSubDirs($entry . '/', $rel));
        }
        sort($dirs);

        return $dirs;
    }

    /**
     * 编辑器网址替换页展示数据。
     *
     * @return array
     */
    public function buildReplaceUrlPageData()
    {
        return array(
            'action_link' => array(
                'text' => lang('config_setting_developer'),
                'href' => route('admin.setting', array(), array('query' => array('dou' => ''))),
            ),
        );
    }

    /**
     * 提交网址替换（字段已由 {@see \Dou\Admin\Request\Tool\ToolFormRequest} 校验与白名单）。
     *
     * @param array $validated
     * @return void
     */
    public function storeReplaceUrl(array $validated)
    {
        // 原始值直传：Tool::replaceUrlInContentTables 经 setField 的 $binds 参数化绑定，
        // 不再做 SQL 字面量转义（否则会双重转义把 \ ' 等写进正文）。
        $old_url = (string) $validated['old_url'];
        $new_url = (string) $validated['new_url'];

        $column = (array) Config::get('module.column_module', array());
        $single = (array) Config::get('module.single_module', array());

        $this->toolModel()->replaceUrlInContentTables($old_url, $new_url, $column, $single);
    }

    /**
     * 自定义后台目录页数据。
     *
     * @return array action_link
     */
    public function buildCustomAdminDirPageData()
    {
        // 顺带兜底清理过期更名任务
        AdminDirRelocationService::removeExpired();

        return array(
            'action_link' => array(
                'text' => lang('config_setting_developer'),
                'href' => route('admin.setting', array(), array('query' => array('dou' => ''))),
            ),
        );
    }

    /**
     * 后台目录更名准备（两阶段，兼容 Windows）。
     *
     * Windows 下当前请求进程持有 admin/index.php 句柄，同请求内 rename 后台目录必然失败，
     * 因此真正的 rename 必须延后到独立请求执行。本方法只做校验，并把校验通过的目标目录
     * 写入一次性任务文件，由浏览器 302 跳转至站点根入口执行。
     *
     * 目录名只接受「字母、数字、点、下划线、横杠」（新名不允许大写字母），并排除会与
     * 站内既有目录冲突的名字。
     *
     * @param string $oldDir 当前后台目录名
     * @param string $newDir 目标后台目录名
     * @return string 更名任务 URL；新旧目录同名时返回空串（无需改名）
     * @throws DomainException 名称非法、含大写、目标已存在或任务落盘失败时
     */
    public function prepareAdminDirRename($oldDir, $newDir)
    {
        $backUrl = route('admin.tool.custom_admin_dir');
        $oldDir = trim((string) $oldDir);
        $newDir = trim((string) $newDir);

        if (!AdminDirRelocationService::isValidName($oldDir) || !AdminDirRelocationService::isValidName($newDir)) {
            throw new DomainException(lang('tool_custom_admin_dir_cue'), $backUrl);
        }

        // 新目录名不允许大写字母：Windows 文件系统不区分大小写，禁止大写可避免
        // 「仅大小写不同」的目录在目标存在性判断上出现跨平台行为不一致。
        if ($newDir !== strtolower($newDir)) {
            throw new DomainException(lang('tool_custom_admin_dir_lowercase'), $backUrl);
        }

        if ($oldDir === $newDir) {
            return '';
        }

        $oldPath = ROOT_PATH . $oldDir;
        $newPath = ROOT_PATH . $newDir;
        if (!is_dir($oldPath)) {
            throw new DomainException(lang('illegal'), $backUrl);
        }
        if (file_exists($newPath)) {
            throw new DomainException(lang('tool_custom_admin_dir_occupied'), $backUrl);
        }

        $token = AdminDirRelocationService::create($oldDir, $newDir);
        if ($token === false) {
            throw new DomainException(lang('tool_custom_admin_dir_write_fail'), $backUrl);
        }

        return ROOT_URL . 'index.php?' . AdminDirRelocationService::QUERY_KEY . '=' . $token;
    }

    /**
     * 将表中某布尔字段 0/1 翻转（供 Ajax）。
     *
     * @param string $module 表/模块逻辑名
     * @param string $item_id 主键
     * @param string $field 字段名
     * @return array|null {value:int 新值, label:string 展示文案}；非法表/字段/当前值返回 null
     */
    public function toggleTableField($module, $item_id, $field)
    {
        $module = (string) $module;
        $field = (string) $field;
        // 仅允许列表页使用的布尔开关字段，避免通用入口被构造为改价/改库存等写操作。
        $allowedFields = array('status', 'hot');
        if ($module === '' || $module === 'chat' || !DB::tableExist($module)) {
            return null;
        }
        if (!in_array($field, $allowedFields, true) || !DB::fieldExist($module, $field)) {
            return null;
        }

        $model = $this->toolModel();
        $value = $model->getTableFieldValue($module, $item_id, $field);
        if (!in_array((string) $value, array('0', '1'), true)) {
            return null;
        }
        $new_value = ((string) $value === '1') ? 0 : 1;

        $model->updateTableField($module, $item_id, $field, $new_value);

        $key = $module . '_' . $field . '_' . $new_value;
        $label = lang($key) !== '' ? lang($key) : lang('status_' . $new_value);

        return array('value' => (int) $new_value, 'label' => (string) $label);
    }

    /**
     * 在传统 editor 与 vditor 间切换配置值。
     *
     * @param string $currentEditorValue config.editor 当前值
     * @return string 切换后的 editor 配置值
     */
    public function getToggledEditorValue($currentEditorValue)
    {
        return $currentEditorValue == 'editor' ? 'vditor' : 'editor';
    }

    /**
     * 写入 config.editor 切换结果。
     *
     * @return void
     */
    public function persistEditorToggle()
    {
        $editor = $this->getToggledEditorValue(Config::get('site.editor', ''));
        $this->toolModel()->updateConfigValueByName('editor', $editor);
    }

    /**
     * 列表拖拽排序辅助：reset 将 module 全部 sort 置 50；open/close 写入会话开关。
     *
     * @param string $act reset|open|close
     * @param string $module 表/模块逻辑名（reset 时用）
     * @param string $douSessionId 会话键名后缀
     * @return void
     */
    public function applySortTool($act, $module, $douSessionId)
    {
        if ($act === 'reset') {
            DB::table($module)->where('id', '>', 0)->update(array('sort' => 50));
        } else {
            $_SESSION[$douSessionId]['sort'] = ($act === 'open') ? true : false;
        }
    }
}
