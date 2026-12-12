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

namespace Dou\Admin\Service\Login;

use Dou\Admin\Model\Manager\Manager;
use Dou\Admin\Service\Auth\AuthService;
use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Infra\Security\Captcha;
use Dou\Core\Infra\Security\ThrottleStore;
use Dou\Core\Service\Admin\AdminLogAction;
use Dou\Admin\Service\Mail\SiteMail;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Infra\Log\Log;
use Dou\Core\Service\BaseService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台密码重置流程。
 *
 * 与 {@see \Dou\Admin\Service\Auth\AuthService} 解耦：本类只处理「忘记密码 → 发邮件
 * → 提交新密码」的独立业务，不写登录态，不依赖当前 guard。
 */
class PasswordResetService extends BaseService
{
    /**
     * 密码重置 POST。
     *
     * @param array $data validated 数据
     * @return array message、back_url、out、timeout
     * @throws DomainException 失败路径抛出（含输入校验、token 校验、邮件发送等）
     */
    public function passwordResetPost(array $data)
    {
        $action = isset($data['action']) && $data['action'] === 'reset' ? 'reset' : 'default';
        if ($action === 'reset') {
            $this->passwordResetComplete($data);

            return array(
                'message' => lang('login_password_reset_success'),
                'back_url' => route('admin.login'),
                'out' => 'out',
                'timeout' => '15',
            );
        }

        $this->passwordResetRequest($data);

        return array(
            'message' => lang('login_password_mail_success'),
            'back_url' => route('admin.login'),
            'out' => 'out',
            'timeout' => '30',
        );
    }

    /**
     * 密码重置页面数据：未带 token 时为发起表单，带 token 时为重置表单。
     *
     * @param mixed $adminId
     * @param mixed $code
     * @return array|null
     */
    public function buildPasswordResetData($adminId, $code)
    {
        if ($adminId || $code) {
            if (!$this->validatePasswordResetToken($adminId, $code)) {
                return null;
            }

            return array(
                'action' => 'reset',
                'admin_id' => $adminId,
                'code' => $code,
            );
        }

        return array(
            'action' => 'default',
        );
    }

    /**
     * 校验重置链接。
     *
     * @param int $adminId 管理员 ID
     * @param string $code 邮件令牌
     * @return bool
     */
    public function validatePasswordResetToken($adminId, $code)
    {
        $user = DB::table('admin')->where('id', (int) $adminId)->find();
        return $user && $this->matchesResetToken($user, $code);
    }

    /**
     * 对照管理员记录校验令牌散列和有效期。
     *
     * @param array $user 管理员记录
     * @param string $code 邮件令牌
     * @return bool
     */
    private function matchesResetToken(array $user, $code)
    {
        return preg_match('/\A[a-f0-9]{64}\z/', $code) === 1 && $user['reset_token'] !== ''
            && $user['reset_token_expires_at'] && strtotime($user['reset_token_expires_at']) > time()
            && hash_equals($user['reset_token'], hash('sha256', $code));
    }

    /**
     * 限频后发送重置邮件，发信失败时保留原链接。
     *
     * @param array $data 表单数据
     * @return void
     */
    private function passwordResetRequest(array $data)
    {
        $store = new ThrottleStore(Config::get('security.throttle.store'));
        if (!$store->attempt('admin-reset-ip:' . request()->ip(), 10, 900)) {
            return;
        }
        $username = trim((string) $data['username']);
        $email = trim((string) $data['email']);
        $user = Manager::findByUsernameAndEmail($username, $email);
        if (!$user || $store->claim('admin-reset-account:' . $user['id'], time() + 60) !== true) {
            return;
        }

        $base = $this->recoveryBaseUrl();
        if ($base === '') {
            Log::warning('Admin password reset site URL invalid', array('channel' => 'auth'));
            return;
        }

        try {
            DB::transaction(function () use ($base, $user) {
                $current = DB::table('admin')->where('id', $user['id'])->lock()->find();
                if (!$current || $current['email'] !== $user['email'] || $current['username'] !== $user['username']
                    || $current['password'] !== $user['password']) {
                    return;
                }

                $code = bin2hex(Captcha::verificationRandomBytes(32));
                if (!Manager::updatePasswordResetToken($current['id'], hash('sha256', $code), time() + 1800)) {
                    throw new \RuntimeException('reset_token_write_failed');
                }

                $url = route('admin.login.password_reset', array(), array(
                    'backend_base' => $base,
                    'query' => array('uid' => $current['id'], 'code' => $code),
                ));
                if (!SiteMail::sendAdminPasswordResetMail($current['email'], lang_all(), $current, $url)) {
                    throw new \RuntimeException('reset_mail_failed');
                }
            });
        } catch (\Exception $e) {
            Log::warning('Admin password reset request failed', array('channel' => 'auth', 'admin_id' => (int) $user['id']));
        }
    }

    /**
     * 从持久站点地址生成邮件使用的后台基址。
     *
     * @return string 合法基址，配置错误时为空
     */
    private function recoveryBaseUrl()
    {
        $domain = trim((string) Config::get('site.domain', ''));
        $parts = parse_url($domain);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || preg_match('/[\x00-\x20\x7f]/', $domain) || strpos($domain, '\\') !== false) {
            return '';
        }

        $scheme = strtolower($parts['scheme']);
        $loopback = in_array(strtolower($parts['host']), array('localhost', '127.0.0.1', '[::1]'), true);
        if (!in_array($scheme, array('http', 'https'), true)) {
            return '';
        }
        if (!$loopback && $scheme === 'http') {
            $domain = 'https' . substr($domain, 4);
        }
        return rtrim($domain, '/') . '/' . ADMIN_DIR . '/';
    }

    /**
     * 消费重置令牌、解除锁定并记录结果。
     *
     * @param array $data 表单数据
     * @return void
     */
    private function passwordResetComplete(array $data)
    {
        if (!AuthService::validNewPassword($data['password'])) {
            throw new DomainException(lang('manager_password_cue'), '', '', '', array(), 'out');
        }
        $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT);
        $completed = DB::transaction(function () use ($data, $passwordHash) {
            $user = DB::table('admin')->where('id', (int) $data['admin_id'])->lock()->find();
            if (!$user || !$this->matchesResetToken($user, $data['code'])) {
                return false;
            }
            if (!Manager::completePasswordReset($user['id'], $passwordHash)
                || !audit()->writeAdminLog((int) $user['id'], AdminLogAction::PASSWORD_RESET, 1, '', 'login', null, $user['username'])) {
                throw new \RuntimeException('admin_password_reset_write_failed');
            }
            return true;
        });

        if (!$completed) {
            throw new DomainException(lang('login_password_reset_fail'), route('admin.login'), '15', '', array(), 'out');
        }
    }
}
