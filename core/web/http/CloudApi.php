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

namespace Dou\Core\Web\Http;

use Dou\Core\Foundation\Configuration\Config;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 主站访问豆壳云服务 API 的薄网关。
 *
 * - **配置入口**：`config/cloud.php` 中的 `cloud.api_base`；请求路径以本类 `PATH_*` 常量为准。
 * - **JSON 信封**：`getJson` / `postJson` / `postJsonEnvelope` 解析 `{code, message, data}`；失败返回 `null`。
 * - **Raw 正文**：`postRaw()` 用于非信封响应（如 HTML 片段）；例如订购 iframe 使用 `PATH_ORDER_EXTEND_CLIENT_HTML`。
 */
class CloudApi
{
    // ---- JSON 信封（getJson / postJson / postJsonEnvelope）----
    const PATH_HEALTH = '/health';
    const PATH_CONNECT = '/connect';
    /**
     * 更新主页聚合片段（POST）：一次返回样式表链接 + 版本信息条 + 四类升级列表。
     * 可更新数量仍由 {@see self::PATH_CONNECT} 独立提供。
     */
    const PATH_UPDATE = '/update';
    const PATH_EXTEND_LIST = '/extend/list';
    const PATH_EXTEND_ITEM = '/extend/item';
    /**
     * 订购扩展客户端 JSON（POST，信封）；与 `PATH_ORDER_EXTEND_CLIENT_HTML` 的 HTML 冻结入口分离。
     */
    const PATH_ORDER_EXTEND_CLIENT = '/order/extend-client';
    const PATH_USER_CLIENT_CHECK = '/user/client-check';
    const PATH_REPORT_COPYRIGHT = '/report/copyright';
    /**
     * 站点安装/升级记录上报（POST）；云端落库到 site / site_event 两张表。
     */
    const PATH_REPORT_SITE = '/report/site';
    const PATH_THEME_MODULE_SUPPORT = '/theme/module-support';
    const PATH_DOWNLOAD_INSTALL_RESOLVE = '/download/install-resolve';

    // ---- Raw HTML（postRaw：iframe 等，非 JSON 信封）----
    /**
     * 订购扩展客户端 HTML（POST，正文为 `text/html`）；云端与同前缀 JSON 路由分入口实现。
     */
    const PATH_ORDER_EXTEND_CLIENT_HTML = '/order/extend_client';

    /**
     * 拼接完整 URL（自动 trim 末尾斜杠，保证不重复）。
     *
     * 未配置 `cloud.api_base` 时返回空串，调用方不得发起请求。
     *
     * @param string $path 形如 '/extend/list' 的相对路径（必须以 '/' 开头）
     * @return string 完整 URL；`cloud.api_base` 为空时返回空串
     */
    public static function url($path)
    {
        $base = rtrim((string) Config::get('cloud.api_base', ''), '/');
        if ($base === '') {
            return '';
        }
        $path = '/' . ltrim((string) $path, '/');
        return $base . $path;
    }

    /**
     * 发送 POST 并解析 JSON 信封；非 JSON / code != 0 返回 null。
     *
     * @param string $path
     * @param array<string, mixed>|string $data
     * @return array<string, mixed>|null 成功时返回 data 字段
     */
    public static function postJson($path, $data = array())
    {
        $url = self::url($path);
        if ($url === '') {
            return null;
        }
        $body = Client::post($url, $data);
        return self::decodeEnvelope($body);
    }

    /**
     * 发送 POST 并返回完整 JSON 信封（含 code / message / data）。
     *
     * 当调用方需要根据 `code` 或 `message` 区分"未授权 / 参数非法 / 资源不存在"等业务错误时使用。
     * 连不上 / 非 JSON 返回 `null`，调用方应回退到本地兜底逻辑。
     *
     * @param string $path
     * @param array<string, mixed>|string $data
     * @return array{code:int, message:string, data:array<string, mixed>}|null
     */
    public static function postJsonEnvelope($path, $data = array())
    {
        $url = self::url($path);
        if ($url === '') {
            return null;
        }
        $body = Client::post($url, $data);
        return self::decodeFullEnvelope($body);
    }

    /**
     * 发送 GET 并解析 JSON 信封；非 JSON / code != 0 返回 null。
     *
     * @param string $path
     * @param array<string, mixed> $query
     * @return array<string, mixed>|null
     */
    public static function getJson($path, array $query = array())
    {
        $url = self::url($path);
        if ($url === '') {
            return null;
        }
        $body = Client::get($url, $query);
        return self::decodeEnvelope($body);
    }

    /**
     * 发送 POST 并返回原始正文（非 JSON 信封：如 HTML 片段、纯文本协议）。
     *
     * @param string $path
     * @param array<string, mixed>|string $data
     * @return string
     */
    public static function postRaw($path, $data = array())
    {
        $url = self::url($path);
        if ($url === '') {
            return '';
        }
        $body = Client::post($url, $data);
        return $body === null ? '' : (string) $body;
    }

    /**
     * 拆解统一 JSON 信封，返回 data；失败返回 null。
     *
     * @param mixed $body
     * @return array<string, mixed>|null
     */
    protected static function decodeEnvelope($body)
    {
        if (!is_string($body) || $body === '') {
            return null;
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded) || !isset($decoded['code'])) {
            return null;
        }
        if ((int) $decoded['code'] !== 0) {
            return null;
        }
        return isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : array();
    }

    /**
     * 拆解统一 JSON 信封，原样返回 code / message / data；非 JSON 返回 null。
     *
     * @param mixed $body
     * @return array{code:int, message:string, data:array<string, mixed>}|null
     */
    protected static function decodeFullEnvelope($body)
    {
        if (!is_string($body) || $body === '') {
            return null;
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded) || !isset($decoded['code'])) {
            return null;
        }
        return array(
            'code' => (int) $decoded['code'],
            'message' => isset($decoded['message']) ? (string) $decoded['message'] : '',
            'data' => isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : array(),
        );
    }
}
