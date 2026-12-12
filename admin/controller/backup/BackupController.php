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

namespace Dou\Admin\Controller\Backup;

use Dou\Admin\Controller\BaseController;
use Dou\Admin\Service\Backup\BackupService;
use Dou\Core\Facade\DB;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 数据备份与恢复
 */
class BackupController extends BaseController
{
    /** @var BackupService */
    private $backupService;

    /**
     * @param BackupService $backupService
     */
    public function __construct(BackupService $backupService)
    {
        $this->backupService = $backupService;
    }

    /**
     * {@inheritDoc}
     */
    protected function layoutVars()
    {
        return parent::layoutVars() + array(
            'cur' => 'backup',
        );
    }

    /**
     * 备份首页（表列表）
     *
     * @return Response
     */
    public function index()
    {
        @set_time_limit(0);
        $data = $this->backupService->buildTableList(DB::getPrefix());

        return $this->view('backup.htm', [
            'ur_here' => lang('backup'),
            'page_actions' => array(
                array('href' => route('admin.backup.restore'), 'text' => lang('backup_restore'), 'style' => ''),
            ),
            'rec' => 'default',
            'table_list' => $data['table_list'],
            'vector_tables' => $data['vector_tables'],
            'totalsize' => $data['totalsize'],
            'filename' => 'D' . date('Ymd') . 'T' . date('His'),
        ]);
    }

    /**
     * 执行备份（分卷、ZIP）
     *
     * @param Request $request
     * @return Response
     */
    public function backup(Request $request)
    {
        @set_time_limit(0);
        $result = $this->backupService->runBackup(
            DB::getPrefix(),
            $request->all()
        );

        return message()->respond(
            $result['message'],
            $result['back_url'],
            '',
            isset($result['timeout']) ? $result['timeout'] : '',
            isset($result['confirm_url']) ? $result['confirm_url'] : ''
        );
    }

    /**
     * 恢复列表
     *
     * @return Response
     */
    public function restore()
    {
        @set_time_limit(0);
        return $this->view('backup.htm', [
            'ur_here' => lang('backup_restore'),
            'page_actions' => array(
                array('href' => route('admin.backup'), 'text' => lang('backup'), 'style' => ''),
            ),
            'rec' => 'restore',
            'file_list' => $this->backupService->buildRestoreFileList(),
        ]);
    }

    /**
     * 导入 ZIP 备份
     *
     * @param Request $request
     * @return Response
     */
    public function import(Request $request)
    {
        @set_time_limit(0);
        $result = $this->backupService->runImport($request->all());

        return message()->respond(
            $result['message'],
            $result['back_url'],
            '',
            isset($result['timeout']) ? $result['timeout'] : '',
            isset($result['confirm_url']) ? $result['confirm_url'] : ''
        );
    }

    /**
     * 删除备份文件
     *
     * 本动作为 DELETE 路由，dou_msg.htm 的二次确认表单必须以 `_method=DELETE` 提交，
     * 否则 POST 打中 DELETE-only 路由会 405（表现为「点了确认什么也没删」），
     * 故统一走 {@see BaseController::respondDeleteResult()} 分流而非自拼 message()。
     *
     * @param Request $request
     * @return Response
     */
    public function destroy(Request $request)
    {
        $result = $this->backupService->runDelete($request->all(), $request->post());

        return $this->respondDeleteResult($result);
    }

    /**
     * 下载备份文件
     *
     * @param Request $request
     * @return void
     */
    public function down(Request $request)
    {
        $this->backupService->streamDownload($request->all());
    }
}
