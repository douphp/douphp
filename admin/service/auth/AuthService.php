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

namespace Dou\Admin\Service\Auth;

use Dou\Admin\Model\Manager\Manager;
use Dou\Core\Facade\DB;
use Dou\Core\Facade\Session;
use Dou\Core\Foundation\Auth\StatefulGuardContract;
use Dou\Core\Service\BaseService;
use Dou\Core\Infra\Security\Captcha;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台管理员认证 Guard。
 *
 * 实现 {@see StatefulGuardContract}：作为后台管理员身份解析与登录状态写入的
 * 唯一入口；业务调用面统一使用 `auth('admin')->method()` 完整写法。
 *
 * 职责边界：
 * - 身份解析：{@see id()} / {@see user()} / {@see check()} / {@see guest()}
 * - 登录写入：{@see attempt()} / {@see login()} / {@see logout()}
 * - Init 期会话恢复：{@see restoreFromSession()}
 * - 登录前置检测（编排层使用）：{@see lockSecondsRemaining()}
 *
 * 编排（验证码 / 提示文案 / event 触发 / cache 清理 / redirect）由
 * {@see \Dou\Admin\Service\Login\AdminLoginFlow} 串接，本类**不**承担。
 * 密码重置流程由 {@see \Dou\Admin\Service\Login\PasswordResetService} 承担。
 *
 * 后台菜单 / 权限判定不在本类内：
 * - 菜单元数据 → {@see \Dou\Admin\Service\Menu\AdminMenuService::basicMenu()}
 * - 权限判定 → {@see \Dou\Admin\Service\Authorization\AdminGate}
 */
class AuthService extends BaseService implements StatefulGuardContract
{
    /** @var array 当前管理员信息（未登录为空数组） */
    private $adminProfile = array();

    /** @var int 当前管理员 ID（未登录为 0） */
    private $adminProfileId = 0;

    public function __construct()
    {
    }

    // ---------------------------------------------------------------------
    // GuardContract / StatefulGuardContract 实现
    // ---------------------------------------------------------------------

    /**
     * 当前管理员 ID；未登录返回 0。
     *
     * @return int
     */
    public function id()
    {
        return $this->adminProfileId;
    }

    /**
     * 当前管理员资料行；未登录返回空数组。
     *
     * @return array
     */
    public function user()
    {
        return $this->adminProfile;
    }

    /**
     * 当前请求是否已认证为后台管理员。
     *
     * @return bool
     */
    public function check()
    {
        return $this->adminProfileId > 0;
    }

    /**
     * 当前请求是否未认证。
     *
     * @return bool
     */
    public function guest()
    {
        return $this->adminProfileId <= 0;
    }

    /**
     * 凭据登录尝试。
     *
     * 校验密码后在行锁内复核凭据版本，并更新登录失败状态。
     *
     * @param array $credentials username / password
     * @param bool $remember 是否同时发放 remember-me 续登凭证
     * @param string $ip 客户端 IP，业务用于 ip 限流 + 写入 admin.last_ip
     * @return bool 是否登录成功
     */
    public function attempt(array $credentials, $remember = false, $ip = '')
    {
        $username = isset($credentials['username']) ? trim((string) $credentials['username']) : '';
        $password = isset($credentials['password']) ? (string) $credentials['password'] : '';

        if ($username === '' || $password === '') {
            return false;
        }

        $model = Manager::findByUsername($username);
        if (!$model) {
            return false;
        }
        $user = $model->getAttributes();
        if (!empty($user['login_locked_at']) && strtotime($user['login_locked_at']) > time()) {
            return false;
        }
        $stored = (string) $user['password'];
        $legacy = strlen($stored) === 32 && ctype_xdigit($stored);
        $valid = self::verifyStoredPassword($password, $stored);
        $upgraded = $valid && $legacy && strlen($password) <= 72 && strpos($password, "\0") === false
            ? password_hash($password, PASSWORD_BCRYPT) : false;

        $verified = DB::transaction(function () use ($user, $stored, $valid, $upgraded) {
            $current = DB::table('admin')->where('id', $user['id'])->lock()->find();
            if (!$current || $current['username'] !== $user['username'] || $current['password'] !== $stored) {
                return null;
            }
            $now = time();
            $lockedUntil = $current['login_locked_at'] ? strtotime($current['login_locked_at']) : 0;
            if ($lockedUntil > $now) {
                return null;
            }
            if (!$valid) {
                $failCount = ($lockedUntil ? 0 : (int) $current['login_fail_count']) + 1;
                Manager::updateLoginFailState($current['id'], $failCount, $failCount >= 5 ? $now + 900 : 0);
                return null;
            }
            if ($upgraded !== false) {
                if (DB::table('admin')->where('id', $current['id'])->update(array('password' => $upgraded)) !== 1) {
                    return null;
                }
                $current['password'] = $upgraded;
            }
            Manager::resetLoginFailState($current['id']);
            return $current;
        });
        if (!$verified) {
            return false;
        }

        $this->login($verified, $remember, (string) $ip);

        return true;
    }

    /**
     * 已知主体行直接登录（注册后立刻登录 / 代登场景）。
     *
     * @param array $user 至少含 admin_id / username / password 的管理员行
     * @param bool $remember 是否发放 remember-me 续登凭证
     * @param string $ip 客户端 IP，用于写入 admin.last_ip
     * @return void
     */
    public function login(array $user, $remember = false, $ip = '')
    {
        if (!session_regenerate_id(true)) {
            throw new \RuntimeException('admin_session_regenerate_failed');
        }

        Session::set('admin_id', $user['id']);
        Session::set('shell', md5($user['username'] . $user['password'] . DOU_SHELL));
        Session::set('ontime', time());

        Manager::updateLastLogin($user['id'], (string) $ip, time());

        if ($remember) {
            $this->issueRememberToken($user);
        }

        $this->hydrate($this->buildAdminPayload($user));
    }

    /**
     * 登出当前管理员：清 session、清 remember 凭证、重置实例状态。
     *
     * @return void
     */
    public function logout()
    {
        try {
            if (isset($_COOKIE[DOU_TOKEN]) && is_string($_COOKIE[DOU_TOKEN])) {
                DB::table('admin')->where('token', hash('sha256', $_COOKIE[DOU_TOKEN]))
                    ->update(array('token' => '', 'token_expires_at' => null));
            }
        } finally {
            unset($_COOKIE[DOU_TOKEN]);
            Session::clear();
            $this->writeRememberCookie('', time() - 3600);
            $this->reset();
        }
    }

    // ---------------------------------------------------------------------
    // Init 期会话恢复（仅供 admin Init 调用）
    // ---------------------------------------------------------------------

    /**
     * 从 session / remember cookie 恢复管理员上下文。
     *
     * Init 期专用入口；恢复成功后内部 hydrate 完成、返回 payload；
     * 恢复失败时实例为 guest 状态、返回 null。
     *
     * @param string $ip 客户端 IP，由 middleware 边界显式传入（仅用于 remember-me 自动续登写 admin.last_ip）
     * @return array|null
     */
    public function restoreFromSession($ip = '')
    {
        if (Session::has('admin_id') && time() - (int) Session::get('ontime', 0) > 604800) {
            $this->logout();
            return null;
        }

        $this->tryRememberLogin((string) $ip);

        $adminId = intval(Session::get('admin_id', 0));
        $shell = (string) Session::get('shell', '');

        $admin = $this->findBySession($adminId, $shell);
        if (!$admin) {
            $this->reset();
            return null;
        }

        Session::set('ontime', time());

        $payload = $this->buildAdminPayload($admin);
        $this->hydrate($payload);

        return $payload;
    }

    // ---------------------------------------------------------------------
    // 状态注入与重置
    // ---------------------------------------------------------------------

    /**
     * 注入后台管理员上下文（由 restoreFromSession / login 内部调用，
     * 也可被测试代码直接调用以模拟已登录状态）。
     *
     * @param array|null $admin
     * @return void
     */
    public function hydrate($admin = null)
    {
        // 隐式 nullable 兼容（5.6 无 ?Type、8.4 弃用隐式 nullable）：去 array 提示，下方 is_array 守护已覆盖。
        if (!is_array($admin) || empty($admin['admin_id'])) {
            $this->reset();
            return;
        }

        $this->adminProfile = $admin;
        $this->adminProfileId = (int) $admin['admin_id'];
    }

    /**
     * 清空后台管理员上下文。
     *
     * @return void
     */
    public function reset()
    {
        $this->adminProfile = array();
        $this->adminProfileId = 0;
    }

    // ---------------------------------------------------------------------
    // 登录前置检测（供编排层 AdminLoginFlow 调用）
    // ---------------------------------------------------------------------

    /**
     * 指定管理员是否处于账号锁定期。
     *
     * @param int $adminId
     * @return bool
     */
    public function isLocked($adminId)
    {
        return Manager::getLoginLockTime((int) $adminId) > time();
    }

    /**
     * 指定管理员当前锁定剩余秒数（未锁定返回 0）。
     *
     * @param int $adminId
     * @return int
     */
    public function lockSecondsRemaining($adminId)
    {
        $lockTime = (int) Manager::getLoginLockTime((int) $adminId);
        $remain = $lockTime - time();
        return $remain > 0 ? $remain : 0;
    }

    // ---------------------------------------------------------------------
    // 内部辅助
    // ---------------------------------------------------------------------

    /**
     * 构建写入登录态（Session / 上下文）的管理员摘要信息。
     *
     * @param array $admin
     * @return array
     */
    private function buildAdminPayload(array $admin)
    {
        $type = ($admin['action_list'] === 'ALL' || $admin['action_list'] === 'ADMIN')
            ? strtolower($admin['action_list'])
            : 'defined';

        return array(
            'admin_id' => $admin['id'],
            'username' => $admin['username'],
            'email' => $admin['email'],
            'type' => $type,
            'action_list' => $admin['action_list'],
            'user_id' => $admin['id'],
        );
    }

    /**
     * 通过会话 admin_id + shell 校验管理员身份。
     *
     * @param mixed $adminId
     * @param mixed $shell
     * @return array|null
     */
    private function findBySession($adminId, $shell)
    {
        $user = DB::table('admin')->where('id', $adminId)->find();
        if (!is_array($user)) {
            return null;
        }

        $checkShell = md5($user['username'] . $user['password'] . DOU_SHELL);
        return hash_equals($checkShell, (string) $shell) ? $user : null;
    }

    /**
     * 尝试通过 remember_token Cookie 自动登录。
     *
     * 续登成功后会一并补发 CSRF 静态令牌（static_admin），保证 PHP session 文件
     * 被 GC 后通过 remember-me 重建的会话也持有可用的表单 token，避免后续任意
     * POST 操作走 {@see \Dou\Admin\Middleware\CsrfMiddleware} 的校验失败分支触发"非法操作"+
     * Session::clear() 假性登出。
     *
     * @param string $ip 客户端 IP，用于 remember-me 续登成功时写 admin.last_ip
     * @return void
     */
    private function tryRememberLogin($ip)
    {
        if (Session::has('admin_id')) {
            return;
        }
        if (!isset($_COOKIE[DOU_TOKEN]) || !is_string($_COOKIE[DOU_TOKEN])) {
            return;
        }

        $tokenHash = hash('sha256', $_COOKIE[DOU_TOKEN]);
        $user = DB::table('admin')->where('token', $tokenHash)->find();
        $expires = $user && $user['token_expires_at'] ? strtotime($user['token_expires_at']) : false;
        if ($expires === false || $expires <= time()) {
            $this->writeRememberCookie('', time() - 3600);
            return;
        }

        $token = bin2hex(Captcha::verificationRandomBytes(32));
        $updated = DB::table('admin')->where('id', $user['id'])->where('token', $tokenHash)
            ->where('token_expires_at', $user['token_expires_at'])->where('token_expires_at', '>', date('Y-m-d H:i:s'))
            ->update(array('token' => hash('sha256', $token), 'last_login' => time(), 'last_ip' => (string) $ip));
        if ($updated !== 1) {
            return;
        }

        if (!session_regenerate_id(true)) {
            throw new \RuntimeException('admin_session_regenerate_failed');
        }
        Session::set('admin_id', $user['id']);
        Session::set('shell', md5($user['username'] . $user['password'] . DOU_SHELL));
        Session::set('ontime', time());
        csrf()->generate('static_admin');
        $this->writeRememberCookie($token, $expires);
    }

    /**
     * 校验后台现有密码，兼容旧版 MD5 散列。
     *
     * @param string $password 输入密码
     * @param string $stored 已存散列
     * @return bool
     */
    public static function verifyStoredPassword($password, $stored)
    {
        return strlen($stored) === 32 && ctype_xdigit($stored)
            ? hash_equals(strtolower($stored), md5($password))
            : password_verify($password, $stored);
    }

    /**
     * 校验后台新密码的字符数及 bcrypt 字节上限。
     *
     * @param string $password 输入密码
     * @return bool
     */
    public static function validNewPassword($password)
    {
        return is_string($password) && strlen($password) <= 72 && strpos($password, "\0") === false
            && preg_match('/\A.{8,}\z/us', $password) === 1;
    }

    /**
     * 为已经校验的密码版本发放 30 天续登凭证。
     *
     * @param array $user 管理员记录
     * @return void
     */
    private function issueRememberToken(array $user)
    {
        $token = bin2hex(Captcha::verificationRandomBytes(32));
        $expires = time() + 30 * 24 * 3600;
        $updated = DB::table('admin')->where('id', $user['id'])->where('password', $user['password'])
            ->update(array('token' => hash('sha256', $token), 'token_expires_at' => date('Y-m-d H:i:s', $expires)));
        if ($updated === 1) {
            $this->writeRememberCookie($token, $expires);
        }
    }

    /**
     * 设置后台续登 Cookie，并清理旧版根路径 Cookie。
     *
     * @param string $token 续登凭证
     * @param int $expires 过期时间戳
     * @return void
     */
    private function writeRememberCookie($token, $expires)
    {
        setcookie(DOU_TOKEN, '', time() - 3600, '/', '', IS_HTTPS, true);
        $path = parse_url(ADMIN_URL, PHP_URL_PATH);
        if (version_compare(PHP_VERSION, '7.3.0', '>=')) {
            setcookie(DOU_TOKEN, $token, array(
                'expires' => $expires,
                'path' => $path,
                'secure' => IS_HTTPS,
                'httponly' => true,
                'samesite' => 'Lax',
            ));
        } else {
            setcookie(DOU_TOKEN, $token, $expires, $path . '; samesite=lax', '', IS_HTTPS, true);
        }
    }
}
