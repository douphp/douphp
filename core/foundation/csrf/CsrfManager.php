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

namespace Dou\Core\Foundation\Csrf;

use Dou\Core\Facade\Session;
use Dou\Core\Support\Str;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * CSRF 令牌管理器：generate / token / verify。
 * 令牌按 id 存于 Session['token'][$id]（即 $_SESSION[DOU_ID]['token'][$id]）。
 *
 * 本类**不**自渲染、**不**清 session、**不** echo/throw —— 令牌校验失败后的拒绝响应
 * （清 session + 报错 / 跳转）由各端 CsrfMiddleware 按端形态承担，与
 * {@see \Dou\Core\Foundation\Middleware\AbstractUserAuthMiddleware} 的 reject 模式一致。
 *
 * 令牌分两类，由 id 前缀区分：
 * - static_*（如 static_admin / static_user）：共享静态令牌，校验成功**不**删除，跨表单复用；
 * - 其它（如 user_login / guestbook）：一次性表单令牌，校验成功后立即删除，抗重放。
 */
class CsrfManager
{
    /**
     * 生成并写入指定 id 的 CSRF 令牌，返回令牌值。
     *
     * 令牌一律由 CSPRNG 生成 32 hex（128bit）。random_bytes 需 PHP 7.0+，
     * 5.6 回退到同为 CSPRNG 的 openssl_random_pseudo_bytes（见 {@see Str::randomHex()}），
     * 不保留 md5(uniqid(rand())) 这类仅 64bit、且熵源可预测的降级分支。
     *
     * @param string $id 令牌标记（static_admin / static_user / 一次性表单 id）
     * @return string
     */
    public function generate($id)
    {
        $value = Str::randomHex(16);
        $stored = Session::get('token', null, $id);
        $tokens = $stored === null ? array() : (array) $stored;
        $tokens[] = $value;
        Session::set('token', $this->isOneTime($id) ? array_slice($tokens, -8) : $value, $id);

        return $value;
    }

    /**
     * 读取指定 id 的当前令牌（不存在返回 null）。
     *
     * @param string $id 令牌标记
     * @return mixed
     */
    public function token($id = 'static_admin')
    {
        $stored = Session::get('token', null, $id);
        return is_array($stored) ? end($stored) : $stored;
    }

    /**
     * 确保指定 id 的令牌存在：已存在则复用其值，不存在则就地 generate 一个，返回令牌值。
     *
     * 每个 session（含匿名）从首次进站起就分发一个 CSRF 令牌，模板 meta / 表单 hidden
     * 渲染、前端 AJAX 全局拦截器注入 X-CSRF-Token 都依赖它非空。登录态切换（如
     * {@see \Dou\Core\Service\User\UserAuthService::login()} 内 `generate('static_user')`）
     * 自行调 generate 旋转令牌防 session fixation，与本方法并行不冲突。
     *
     * 仅用于 static_* 类共享令牌；一次性令牌（每次提交后消费、需抗重放）仍需调用方显式
     * 在 GET 阶段 generate。
     *
     * @param string $id 令牌标记（static_admin / static_user 等）
     * @return string
     */
    public function ensure($id)
    {
        $current = $this->token($id);
        if (is_string($current) && $current !== '') {
            return $current;
        }

        return $this->generate($id);
    }

    /**
     * 校验令牌：命中返回 true，未命中返回 false。
     *
     * 一次性令牌（非 static_ 前缀）校验成功后立即删除；静态令牌保留复用。
     * 纯布尔判定：**不**清 session、**不** echo/throw，由调用方（CsrfMiddleware）决定拒绝响应。
     *
     * @param string $token 待校验令牌
     * @param string $id 令牌标记
     * @return bool
     */
    public function verify($token, $id = 'static_admin')
    {
        $id = $id ? $id : 'static_admin';
        $tokens = (array) Session::get('token', null, $id);
        foreach ($tokens as $key => $value) {
            if (hash_equals((string) $value, (string) $token)) {
                if ($this->isOneTime($id)) {
                    unset($tokens[$key]);
                    if ($tokens) {
                        Session::set('token', $tokens, $id);
                    } else {
                        Session::del('token', $id);
                    }
                }
                return true;
            }
        }

        return false;
    }

    /**
     * 校验令牌但不消费：命中返回 true，未命中返回 false。
     *
     * 与 {@see verify()} 区别：一次性令牌**不**从 Session 删除——令牌仍可被
     * 后续真正提交所消费。专为 AJAX 表单预检场景设计：dou.js 中 douSubmit() 先发
     * `?do=callback` AJAX 验证，再用同一令牌走原生表单 submit；若中间件在 AJAX
     * 阶段消费一次性令牌，原生 submit 必撞「非法操作」。
     *
     * 静态令牌（static_ 前缀）的 verify() 本就不删除 token，对它来说 check()
     * 与 verify() 行为完全等价；保留两套接口仅为语义清晰。
     *
     * @param string $token 待校验令牌
     * @param string $id 令牌标记
     * @return bool
     */
    public function check($token, $id = 'static_admin')
    {
        $id = $id ? $id : 'static_admin';
        foreach ((array) Session::get('token', null, $id) as $value) {
            if (hash_equals((string) $value, (string) $token)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 是否一次性令牌（非 static_ 前缀）。
     *
     * @param string $id 令牌标记
     * @return bool
     */
    public function isOneTime($id)
    {
        return strpos((string) $id, 'static_') !== 0;
    }
}
