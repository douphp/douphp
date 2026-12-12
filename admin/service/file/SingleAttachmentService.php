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

namespace Dou\Admin\Service\File;

use Dou\Core\Facade\DB;
use Dou\Core\Facade\Session;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Service\Attachment\AttachQuery;
use Dou\Core\Support\Check;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 管理三个业务模块的单文件草稿与保存。
 */
class SingleAttachmentService
{
    /** @var array 支持单文件的业务模块 */
    const MODULES = array('download', 'item', 'video');

    /**
     * 登记本次编辑与打开时的文件编号。
     *
     * @param string $module 模块名
     * @param int $id 业务编号
     * @param int $adminId 管理员编号
     * @param string $number 当前附件编号
     * @return array 模板数据
     */
    public function open($module, $id, $adminId, $number = '')
    {
        if ($id > 0) {
            attachment()->cleanupUserDrafts('admin', $adminId, $module);
        }
        $token = attachment()->newDraftToken('admin', $adminId);
        $forms = (array) Session::get('single_attachment_forms', array());
        $now = time();
        foreach ($forms as $key => $form) {
            if ($form['expires'] <= $now) {
                unset($forms[$key]);
            }
        }
        $forms[$token] = array('admin' => $adminId, 'module' => $module, 'id' => (int) $id,
            'number' => $number, 'expires' => $now + 86400);
        Session::set('single_attachment_forms', $forms);

        $row = $number !== '' ? DB::table('file')->where('module', $module)->where('item_id', (string) $id)
            ->where('type', 'single')->where('status', 'owned')->where('number', $number)->find() : null;

        return array('token' => $token, 'html' => $row ? (new AttachQuery())->renderItemHtml($row) : '');
    }

    /**
     * 验证单文件草稿作用域。
     *
     * @param string $module 模块名
     * @param int $id 打开时的业务编号
     * @param int $adminId 管理员编号
     * @param string $token 草稿令牌
     * @return array 表单快照
     */
    public function form($module, $id, $adminId, $token)
    {
        $forms = (array) Session::get('single_attachment_forms', array());
        if (!is_string($token) || !isset($forms[$token]) || $forms[$token]['admin'] !== $adminId || $forms[$token]['module'] !== $module
            || $forms[$token]['id'] !== (int) $id || $forms[$token]['expires'] <= time()) {
            throw new DomainException(lang('single_attachment_expired'));
        }

        return $forms[$token];
    }

    /**
     * 校验新填写的外链并取出附件变更。
     *
     * @param array $data 表单数据
     * @param string $oldRemote 已保存地址
     * @return array 单文件变更
     */
    public function prepare(array &$data, $oldRemote = '')
    {
        $change = array(
            'action' => isset($data['file_action']) ? $data['file_action'] : '',
            'number' => isset($data['file_selection']) ? $data['file_selection'] : '',
            'token' => isset($data['file_form_token']) ? $data['file_form_token'] : '',
        );
        unset($data['file'], $data['file_selection'], $data['file_action'], $data['file_form_token']);
        if (isset($data['remote_url'])) {
            $remote = trim((string) $data['remote_url']);
            if ($remote === trim((string) $oldRemote)) {
                unset($data['remote_url']);
            } elseif ($remote !== '' && (!preg_match('#^https?://#i', $remote) || !filter_var($remote, FILTER_VALIDATE_URL))) {
                throw new DomainException(lang('single_attachment_url_invalid'));
            } else {
                $data['remote_url'] = $remote;
            }
        }

        return $change;
    }

    /**
     * 在业务事务内提交单文件变更。
     *
     * @param string $module 模块名
     * @param int $id 业务编号
     * @param int $adminId 管理员编号
     * @param array $change 附件变更
     * @param bool $creating 是否新建
     * @return string 待删除的旧编号
     */
    public function commit($module, $id, $adminId, array $change, $creating = false)
    {
        if ($change['action'] === '') {
            return '';
        }
        $form = $this->form($module, $creating ? 0 : $id, $adminId, $change['token']);
        $row = DB::table($module)->field('file')->where('id', $id)->lock('FOR UPDATE')->find();
        if (!$row || (string) $row['file'] !== $form['number']) {
            throw new DomainException(lang('single_attachment_conflict'));
        }
        $old = $form['number'];
        $now = date('Y-m-d H:i:s');
        $number = '';
        if ($change['action'] === 'replace' && is_string($change['number']) && Check::fileNumber($change['number'])) {
            $number = $change['number'];
            $saved = DB::table('file')->where('module', $module)->where('type', 'single')->where('number', $number)
                ->where('status', 'draft')->where('uploader_type', 'admin')->where('uploader_id', $adminId)
                ->where('draft_token', $change['token'])->where('draft_expire_at', '>', $now)
                ->update(array('item_id' => (string) $id, 'status' => 'owned', 'draft_token' => '',
                    'draft_expire_at' => null, 'last_used_at' => $now));
            if ((int) $saved !== 1) {
                throw new DomainException(lang('file_claim_failed'));
            }
        } elseif ($change['action'] !== 'clear') {
            throw new DomainException(lang('illegal'));
        }
        if ($old !== '' && DB::table('file')->where('module', $module)->where('item_id', (string) $id)
                ->where('type', 'single')->where('status', 'owned')->where('number', $old)
                ->update(array('status' => 'retired', 'item_id' => '0', 'last_used_at' => $now)) === false) {
            throw new DomainException(lang('operation_failed'));
        }
        if (DB::table($module)->where('id', $id)->update(array('file' => $number)) === false) {
            throw new DomainException(lang('operation_failed'));
        }

        return $old;
    }

    /**
     * 删除已解除归属的单文件，失败保留记录供下次重试。
     *
     * @param string $number 待清理编号
     * @return void
     */
    public function purge($number)
    {
        if ($number === '') {
            return;
        }
        try {
            DB::transaction(function () use ($number) {
                $row = DB::table('file')->where('number', $number)->where('type', 'single')
                    ->where('status', 'retired')->where('item_id', '0')->lock('FOR UPDATE')->find();
                if (!$row || !in_array($row['module'], self::MODULES, true) || $row['storage_driver'] !== 'local'
                    || !preg_match('#^images/' . $row['module'] . '/single/[a-f0-9]{64}\.[a-z0-9]+$#D', $row['file'])) {
                    return;
                }
                $dir = ROOT_PATH . 'images/' . $row['module'] . '/single';
                $path = ROOT_PATH . $row['file'];
                $realDir = realpath($dir);
                if ($realDir === false && !file_exists($dir) && !is_link($dir)) {
                    DB::table('file')->where('number', $number)->delete();
                    return;
                }
                if ($realDir === false || strcasecmp(str_replace(chr(92), '/', $realDir), $dir) !== 0
                    || is_link($path) || (file_exists($path) && (!is_file($path) || !@unlink($path)))) {
                    DB::table('file')->where('number', $number)->update(array('last_used_at' => date('Y-m-d H:i:s')));
                    error_log('DouPHP: single attachment purge failed ' . $number);
                    return;
                }
                DB::table('file')->where('number', $number)->delete();
            });
        } catch (\Exception $e) {
            error_log('DouPHP: single attachment purge failed ' . $number);
        }
    }

    /**
     * 重试近期未成功的磁盘删除。
     *
     * @return void
     */
    public function retryPurges()
    {
        $rows = DB::table('file')->where('type', 'single')->where('status', 'retired')->where('item_id', '0')
            ->whereIn('module', self::MODULES)->where('last_used_at', '<', date('Y-m-d H:i:s', time() - 300))
            ->field('number')->order('last_used_at ASC')->limit(5)->select();
        foreach ((array) $rows as $row) {
            $this->purge($row['number']);
        }
    }
}
