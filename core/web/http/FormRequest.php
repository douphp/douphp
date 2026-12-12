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

use Dou\Core\Facade\DB;
use Dou\Core\Web\Validation\Validator;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 表单请求基类（验证 + 白名单字段提取）
 *
 * 由容器解析时附带 scene 字段（控制器方法名），用于业务场景区分。
 */
abstract class FormRequest
{
    /** @var string 当前场景（如 store/update） */
    protected $scene = '';

    /**
     * @param string $scene
     */
    public function __construct($scene = '')
    {
        $this->scene = $this->normalizeScene(trim((string) $scene));
    }

    /**
     * 返回规则数组，格式 ['field' => 'rule1|rule2']。
     *
     * @return array
     */
    abstract public function rules();

    /**
     * 执行校验并返回白名单字段（仅 POST 数据）。
     *
     * @return array
     */
    public function validated()
    {
        $rules = (array) $this->rules();
        $data = $this->validationData();

        $validator = new Validator(
            DB::getFacadeRoot(),
            lang_all(),
            request()->routeModule()
        );
        $validator->validate($data, $rules);

        if (empty($rules)) {
            return array();
        }

        return array_intersect_key($data, $rules);
    }

    /**
     * 提供校验数据源，默认仅使用 POST。
     *
     * @return array
     */
    protected function validationData()
    {
        return request() ? (array) request()->post() : array();
    }

    /**
     * 归一化场景名称，子类可覆盖实现自定义映射。
     *
     * @param string $scene
     * @return string
     */
    protected function normalizeScene($scene)
    {
        return $scene;
    }
}
