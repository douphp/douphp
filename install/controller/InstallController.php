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

namespace Dou\Install\Controller;

use Dou\Install\Foundation\Context\InstallContext;
use Dou\Install\Service\ConfigWriterService;
use Dou\Install\Service\DatabaseInstallService;
use Dou\Install\Support\Helper;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 执行安装（POST）。
 *
 *   ?route=install/post     — 表单完整提交（成功后写入 session 用户名并 302 到 ?route=finish）
 *   ?route=install/callback — AJAX 预校验，回显错误片段；通过时返回空串让前端继续 submit
 */
class InstallController
{
    /** @var InstallContext */
    private $ctx;

    /** @var DatabaseInstallService */
    private $service;

    public function __construct(InstallContext $ctx)
    {
        $this->ctx = $ctx;
        $this->service = new DatabaseInstallService(
            $ctx->lang,
            new ConfigWriterService()
        );
    }

    /**
     * 表单完整提交。
     *
     * @return void
     */
    public function post()
    {
        require_once INSTALL_PATH . 'init/php_version_gate.php';
        douphp_require_min_php();

        $token = isset($_POST['token']) ? (string) $_POST['token'] : '';
        if (!$this->ctx->csrf->verify($token, 'static_admin')) {
            Helper::douMsg($this->ctx->view, $this->ctx->lang, $this->ctx->lang['cue_illegal'], 'index.php?route=setting');
        }

        $cue = $this->validate($_POST);
        if ($cue !== '') {
            Helper::douMsg($this->ctx->view, $this->ctx->lang, $cue, 'index.php?route=setting');
        }

        $result = $this->service->runInstall($_POST);
        $_SESSION['username'] = isset($result['username']) ? $result['username'] : '';
        // 暂存本次安装版本，供 finish 请求（独立 HTTP）上报安装记录时读取（finish 上下文无 DB）。
        $_SESSION['douphp_version'] = isset($result['douphp_version']) ? $result['douphp_version'] : '';
        Helper::redirect('index.php?route=finish');
    }

    /**
     * AJAX 预校验：错误时回显 cue 片段；通过时输出空让前端真正提交。
     *
     * @return void
     */
    public function callback()
    {
        require_once INSTALL_PATH . 'init/php_version_gate.php';
        douphp_require_min_php();

        $token = isset($_POST['token']) ? (string) $_POST['token'] : '';
        if (!$this->ctx->csrf->verify($token, 'static_admin')) {
            echo '<p class="cue"><strong>' . $this->ctx->lang['wrong'] . '：</strong>' . $this->ctx->lang['cue_illegal'] . '</p>';
            exit;
        }

        $cue = $this->validate($_POST);
        if ($cue !== '') {
            echo '<p class="cue"><strong>' . $this->ctx->lang['wrong'] . '：</strong>' . $cue . '</p>';
        }
        exit;
    }

    /**
     * 账号校验 + 数据库连接/建库校验。
     *
     * @param array $post
     * @return string 空串表示通过；否则返回错误提示
     */
    private function validate(array $post)
    {
        $cue = $this->service->validateAccount($post);
        if ($cue !== '') {
            return $cue;
        }

        $dbhost = isset($post['dbhost']) ? trim((string) $post['dbhost']) : '';
        $dbname = isset($post['dbname']) ? trim((string) $post['dbname']) : '';
        $dbuser = isset($post['dbuser']) ? trim((string) $post['dbuser']) : '';
        $dbpass = isset($post['dbpass']) ? (string) $post['dbpass'] : '';
        return $this->service->connectAndCreateDatabase($dbhost, $dbuser, $dbpass, $dbname);
    }
}
