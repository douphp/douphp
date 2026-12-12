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

namespace Dou\Admin\Request\Parameter;

use Dou\Admin\Model\Parameter\Parameter;
use Dou\Core\Support\Check;
use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 参数值批量保存（save）：按当前分组动态生成可提交字段白名单。
 */
class ParameterSetFormRequest extends FormRequest
{
    /** @var Parameter */
    private $parameterModel;

    /**
     * @param string $scene
     */
    public function __construct($scene = '')
    {
        parent::__construct($scene);
        $this->parameterModel = new Parameter();
    }

    /**
     * @return array
     */
    public function rules()
    {
        $post = request() ? (array) request()->post() : array();
        $groupRaw = isset($post['group']) ? (string) $post['group'] : '';
        $group = '';
        if ($groupRaw !== '' && Check::letter($groupRaw)) {
            $group = $groupRaw;
        }

        $allowedNames = $this->parameterModel->fetchNamesForSetWhitelist($group);

        $rules = array(
            'token' => 'required',
            'group' => '',
        );

        if (is_array($allowedNames)) {
            foreach ($allowedNames as $name) {
                if ($name === '' || $name === 'token' || $name === 'group') {
                    continue;
                }
                $rules[$name] = '';
            }
        }

        return $rules;
    }
}
