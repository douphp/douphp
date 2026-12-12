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

namespace Dou\Front\Controller\File;

use Dou\Core\Foundation\Api\ApiCodes;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Web\Http\ApiResponse;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;
use Dou\Front\Controller\BaseController;
use Dou\Front\Service\File\FileService;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 前台通用文件上传控制器（route=file/...）
 *
 * 薄壳：只做参数提取、身份校验与响应输出；上传/删除/渲染全部在 {@see FileService}。
 * 游客在路由层已被 auth_modes['file'] = 'required' 拦下，此处再判一次会员 ID 作为纵深防御。
 */
class FileController extends BaseController
{
    /** @var FileService */
    private $fileService;

    /**
     * @param FileService $fileService
     */
    public function __construct(FileService $fileService)
    {
        $this->fileService = $fileService;
    }

    /**
     * 上传文件，返回列表 HTML。
     *
     * @param Request $request
     * @return Response
     */
    public function box(Request $request)
    {
        $userId = (int) auth('front')->id();
        if ($userId <= 0) {
            return ApiResponse::error(ApiCodes::AUTH_REQUIRED, lang('file_login_required'), array(), 401);
        }

        $target = (string) $request->basicString('target');
        if ($target === '') {
            // 兼容旧主题脚本仍发送 prefix 的场景
            $target = (string) $request->basicString('prefix');
        }

        try {
            $html = $this->fileService->upload(
                $request->basicString('module'),
                $target,
                $request->enum('type', array('main', 'gallery', 'attach'), ''),
                (string) $request->input('item_id', ''),
                (string) $request->post('draft_token', ''),
                $userId,
                array(
                    'img_width' => $request->digits('img_width', 0),
                    'extensions' => (string) $request->input('extensions', ''),
                    'max_size' => (int) $request->input('max_size', 0),
                )
            );
        } catch (DomainException $e) {
            return ApiResponse::error(ApiCodes::BUSINESS_RULE_VIOLATION, $e->getMessage(), array(), 422);
        }

        return $this->response($html);
    }

    /**
     * 删除文件，返回剩余列表 HTML。
     *
     * @param Request $request
     * @return Response
     */
    public function destroy(Request $request)
    {
        $userId = (int) auth('front')->id();
        if ($userId <= 0) {
            return ApiResponse::error(ApiCodes::AUTH_REQUIRED, lang('file_login_required'), array(), 401);
        }

        $target = (string) $request->basicString('target');
        if ($target === '') {
            // 兼容旧主题脚本仍发送 prefix 的场景
            $target = (string) $request->basicString('prefix');
        }

        try {
            $html = $this->fileService->delete(
                (string) $request->input('number', ''),
                $target,
                $userId,
                (string) $request->post('draft_token', '')
            );
        } catch (DomainException $e) {
            return ApiResponse::error(ApiCodes::BUSINESS_RULE_VIOLATION, $e->getMessage(), array(), 422);
        }

        return $this->response($html);
    }
}
