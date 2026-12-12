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

namespace Dou\Admin\Request\Module;

use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 模块卸载 POST 校验（scene=destroy，与 ModuleController::destroy 对应）。
 *
 * 确认表单仅 POST confirm，extend_id/token 在 action URL 查询串上，故合并 GET。
 */
class ModuleUninstallFormRequest extends FormRequest
{
    /**
     * 合并 POST 与查询串上的 extend_id（及可选 token 不参与白名单）。
     *
     * @return array
     */
    protected function validationData()
    {
        $data = parent::validationData();

        if (request() !== null) {
            $extendId = trim((string) request()->input('extend_id', ''));
            if ($extendId !== '') {
                $data['extend_id'] = $extendId;
            }
        }

        return $data;
    }

    /**
     * @return array
     */
    public function rules()
    {
        if ($this->scene === 'destroy') {
            return array(
                'extend_id' => 'required|regex:/^[A-Za-z0-9-_.]+$/',
            );
        }

        return array();
    }

    /**
     * 校验失败时补齐返回链接，便于入口 `$context->message->respond()` 跳转回卸载列表。
     *
     * @return array
     */
    public function validated()
    {
        try {
            return parent::validated();
        } catch (DomainException $e) {
            if ($e->getBackUrl() !== '') {
                throw $e;
            }

            throw new DomainException($e->getMessage(), route('admin.module.uninstall'));
        }
    }
}
