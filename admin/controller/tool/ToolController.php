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

namespace Dou\Admin\Controller\Tool;

use Dou\Admin\Controller\BaseController;
use Dou\Admin\Request\Tool\ToolFormRequest;
use Dou\Admin\Service\Tool\ToolService;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Service\System\ModuleLanguageManifest;
use Dou\Core\Support\Check;
use Dou\Core\Web\Http\ApiResponse;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;
use Dou\Core\Web\I18n\JsLangExporter;
use Dou\Core\Web\Routing\JsRouteExporter;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 系统工具（目录检测、URL 替换等）
 *
 * 网址替换 POST 使用 {@see ToolFormRequest}（scene=store）；业务由 {@see ToolService} 承载。
 */
class ToolController extends BaseController
{
    /** @var ToolService */
    private $toolService;

    /**
     * @param ToolService $toolService
     */
    public function __construct(ToolService $toolService)
    {
        $this->toolService = $toolService;
    }

    /**
     * @return Response
     */
    public function directoryCheck()
    {
        $bundle = $this->toolService->buildDirectoryCheckData();

        return $this->view('tool.htm', [
            'ur_here' => lang('tool_directory_check'),
            'rec' => 'directory_check',
            'writeable_list' => $bundle['writeable_list'],
        ]);
    }

    /**
     * @return Response
     */
    public function replaceUrl()
    {
        $bundle = $this->toolService->buildReplaceUrlPageData();

        return $this->view('tool.htm', [
            'ur_here' => lang('tool_replace_url'),
            'page_actions' => array(
                array('href' => $bundle['action_link']['href'], 'text' => $bundle['action_link']['text'], 'style' => ''),
            ),
            'rec' => 'replace_url',
        ]);
    }

    /**
     * 提交编辑器网址批量替换。
     *
     * 字段规则见 {@see ToolFormRequest::rules()}；Action 注入 scene=store。
     *
     * @param ToolFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function store(ToolFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();

        $this->toolService->storeReplaceUrl($data);

        return redirect(route('admin.index'))->with('success', lang('tool_replace_url') . lang('success'));
    }

    /**
     * @return Response
     */
    public function customAdminDir()
    {
        $bundle = $this->toolService->buildCustomAdminDirPageData();

        return $this->view('tool.htm', [
            'ur_here' => lang('tool_custom_admin_dir'),
            'page_actions' => array(
                array('href' => $bundle['action_link']['href'], 'text' => $bundle['action_link']['text'], 'style' => ''),
            ),
            'rec' => 'custom_admin_dir',
            'admin_dir' => ADMIN_DIR,
            'developer_mode' => true,
        ]);
    }

    /**
     * 提交后台目录更名。
     *
     * Windows 下本请求进程占用 admin/index.php 句柄，无法在框架内直接 rename 后台目录，
     * 故校验通过后 302 到站点根入口，由独立请求领取任务并完成改名。
     *
     * @param Request $request
     * @return Response
     */
    public function customAdminDirSave(Request $request)
    {
        $newDir = (string) $request->post('new_dir', '');

        $relocateUrl = $this->toolService->prepareAdminDirRename(ADMIN_DIR, $newDir);

        // 同名无需改名，直接回后台首页。
        if ($relocateUrl === '') {
            return redirect(ADMIN_URL);
        }

        return redirect($relocateUrl);
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function sort(Request $request)
    {
        $act = $request->rec('act', 'close');
        // slug 允许下划线（如 ai_provider / ai_model），alpha 仅纯字母会把这些模块名过滤成默认值
        $module = $request->slug('module', 'article');

        $this->toolService->applySortTool($act, $module, DOU_ID);

        return redirect($this->safeBackUrl($request));
    }

    /**
     * Ajax：切换列表布尔字段（0/1 取反），返回新值与展示文案（非法请求静默返回）。
     *
     * @param Request $request
     * @return Response
     */
    public function changeField(Request $request)
    {
        $module = $request->input('module', '');
        if (!Check::letter($module)) {
            return $this->response('');
        }
        $item_id = $request->input('item_id', '');
        if (!Check::number($item_id)) {
            return $this->response('');
        }
        $field = (string) $request->input('field', 'status');
        if (!Check::letter($field)) {
            return $request->wantsJson()
                ? ApiResponse::error('INVALID_PARAMS', lang('illegal'), array(), 422)
                : $this->response('');
        }

        $result = $this->toolService->toggleTableField($module, $item_id, $field);
        if ($result === null) {
            return $request->wantsJson()
                ? ApiResponse::error('INVALID_PARAMS', lang('illegal'), array(), 422)
                : $this->response('');
        }

        if ($request->wantsJson()) {
            return ApiResponse::success($result, (string) $result['label']);
        }

        return $this->response($result['label']);
    }

    /**
     * @return Response
     */
    public function editor(Request $request)
    {
        $this->toolService->persistEditorToggle();

        return redirect($this->safeBackUrl($request));
    }

    /**
     * 取「返回来源页」跳转地址。
     *
     * Referer 由客户端可控，直接回跳等于开放重定向；这里只接受与当前站点同源的
     * 地址，其余一律回落后台首页。
     *
     * @param Request $request
     * @return string
     */
    private function safeBackUrl(Request $request)
    {
        $fallback = route('admin.index');
        $referer = trim((string) $request->header('referer', ''));
        if ($referer === '') {
            return $fallback;
        }

        // 站内相对路径（不含协议、且不是 //host 形式的协议相对 URL）直接放行
        if (strpos($referer, '//') !== 0 && !preg_match('#^[a-z][a-z0-9+.\-]*:#i', $referer)) {
            return substr($referer, 0, 1) === '/' ? $referer : $fallback;
        }

        $refererHost = parse_url($referer, PHP_URL_HOST);
        if (!is_string($refererHost) || $refererHost === '') {
            return $fallback;
        }

        $currentHost = parse_url(defined('ROOT_URL') ? ROOT_URL : '', PHP_URL_HOST);
        if (!is_string($currentHost) || $currentHost === '') {
            $currentHost = $request->host();
        }
        $currentHost = preg_replace('/:\d+$/', '', (string) $currentHost);

        return strcasecmp($refererHost, $currentHost) === 0 ? $referer : $fallback;
    }

    /**
     * 后台命名路由 manifest 脚本（window.__douRouteManifest = {...};）。
     *
     * 由 javascript.tpl 以 `<script src="{route('admin.tool.routes_js')}?v={hash}">` 阻塞加载，
     * route.js 之前就位。内容只是 name => pattern 映射，按内容指纹 immutable 缓存；路由表变更时
     * Init 生成的 ?v= 指纹随之变化触发浏览器重新拉取。
     *
     * 早期 Init 已下发 text/html 与 no-cache 头，这里先 header_remove 再以 application/javascript
     * 重写，避免与 SecurityHeaders 的 X-Content-Type-Options: nosniff 冲突导致脚本被拦。
     *
     * @return Response
     */
    public function routesJs()
    {
        $js = JsRouteExporter::ensureCachedManifest('Admin');
        $hash = JsRouteExporter::manifestHash('Admin');

        if (function_exists('header_remove')) {
            header_remove('Content-Type');
            header_remove('Cache-Control');
            header_remove('Pragma');
            header_remove('Expires');
            header_remove('Last-Modified');
        }

        return $this->response($js, 200, array(
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'ETag' => '"' . $hash . '"',
        ));
    }

    /**
     * 后台语言包 manifest 脚本（window.__douLang = {...};）。
     *
     * 与 {@see routesJs()} 同模式：javascript.tpl 以 `<script src="{route('admin.tool.lang_js')}?v={hash}">`
     * 在 common.js 之前阻塞加载，供 js/lang.js 的 lang() 取译串。内容为当前请求已加载的
     * 译串全表（lang_all()），按内容指纹 immutable 缓存；译串变更时 Init 生成的 ?v= 指纹随之变化。
     *
     * @return Response
     */
    public function langJs()
    {
        // 与 admin Init 解析出的实际生效语言包一致：站点语言缺 admin/common.lang.php 时回退中文
        $pack = (string) Config::get('admin.lang_pack', '');
        if ($pack === '') {
            $pack = ModuleLanguageManifest::resolveAdminPack(Config::get('site.language.default', ''));
        }
        $js = JsLangExporter::ensureCachedLangScript('admin', $pack);
        $hash = JsLangExporter::manifestHash('admin', $pack);

        if (function_exists('header_remove')) {
            header_remove('Content-Type');
            header_remove('Cache-Control');
            header_remove('Pragma');
            header_remove('Expires');
            header_remove('Last-Modified');
        }

        return $this->response($js, 200, array(
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'ETag' => '"' . $hash . '"',
        ));
    }
}
