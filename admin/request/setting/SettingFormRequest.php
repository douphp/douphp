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

namespace Dou\Admin\Request\Setting;

use Dou\Admin\Model\Setting\Setting;
use Dou\Admin\Service\Menu\AdminTabResolver;
use Dou\Core\Domain\Currency\CurrencyCatalog;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Support\Check;
use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 设置表单（update 场景）。
 *
 * 字段白名单由 {@see Setting::fetchAllConfigFieldRules()} 与
 * {@see Setting::fetchParameterPrefixedRules()} 动态生成；
 * language 在非 developer Tab 下必填，规则与 Setting::persistFromValidated 一致。
 */
class SettingFormRequest extends FormRequest
{
    /**
     * @return Setting
     */
    protected function settingModel()
    {
        return new Setting();
    }

    /**
     * 校验失败时附带设置返回链接（与 `message->respond()` 第二参 url 一致）。
     *
     * @return array
     */
    public function validated()
    {
        try {
            $data = parent::validated();
        } catch (DomainException $e) {
            if ($e->getBackUrl() !== '') {
                throw $e;
            }

            throw new DomainException(
                $e->getMessage(),
                route('admin.setting'),
                $e->getTimer(),
                $e->getConfirmUrl(),
                $e->hasErrors() ? $e->getErrors() : array()
            );
        }

        // 基准币 = 默认语言货币：小数位不能超过该币种 ISO 小数位（如 JPY 只能 0 位）
        if (isset($data['currency_code']) && $data['currency_code'] !== '') {
            $code = strtoupper(trim((string) $data['currency_code']));
            $decimals = isset($data['currency_decimal']) ? $data['currency_decimal'] : '';
            if (!CurrencyCatalog::has($code) || !CurrencyCatalog::isValidDecimals($code, $decimals)) {
                throw new DomainException(lang('config_currency_invalid'), route('admin.setting'));
            }
        }

        if (isset($data['domain']) && (!is_string($data['domain']) || !Check::siteUrl(trim($data['domain'])))) {
            $message = lang('config_domain_invalid');
            throw new DomainException($message, route('admin.setting'), '', '', array('domain' => $message));
        }

        return $data;
    }

    /**
     * @return array
     */
    public function rules()
    {
        $model = $this->settingModel();
        $rules = array_merge(
            $model->fetchAllConfigFieldRules(),
            $model->fetchParameterPrefixedRules()
        );

        $tabRoute = '';
        if (request() !== null) {
            $tabRoute = trim((string) request()->input('tab', ''));
        }

        if ($tabRoute === 'developer') {
            $rules['language'] = '';
        } else {
            $rules['language'] = 'required|regex:/^[a-z_]+$/';
        }

        // 仅当站点存在对应 config 行时校验，避免未升级站点保存设置被必填卡住
        $configNames = array_keys($model->fetchAllConfigFieldRules());
        $configTabs = $model->fetchConfigTabs();
        if (SYSTEM_SIGN !== 'api' && $this->fieldInSubmittedTab($configTabs, 'domain', $tabRoute)) {
            $rules['domain'] = 'required';
        }
        if (in_array('currency_code', $configNames, true) && $this->fieldInSubmittedTab($configTabs, 'currency_code', $tabRoute)) {
            $rules['currency_code'] = 'required|regex:/^[A-Z]{3}$/';
        }
        if (in_array('currency_decimal', $configNames, true) && $this->fieldInSubmittedTab($configTabs, 'currency_decimal', $tabRoute)) {
            $rules['currency_decimal'] = 'required|integer';
        }

        return $rules;
    }

    /**
     * 字段是否渲染在当前提交 Tab 的表单内。
     *
     * 普通设置页一个表单渲染全部 config_group 分组；开发者入口（?dou，提交 tab=developer）
     * 只渲染 tab=developer 的行。其余分组的字段（如 display 分组的货币项）与 tab 为空的
     * hidden 行都不在表单内，提交数据中天然缺失，硬编码必填会把保存卡住。
     *
     * @param array $configTabs config.name => tab
     * @param string $name
     * @param string $tabRoute
     * @return bool
     */
    private function fieldInSubmittedTab(array $configTabs, $name, $tabRoute)
    {
        $tab = isset($configTabs[$name]) ? $configTabs[$name] : '';
        if ($tab === '') {
            return false;
        }

        if ($tabRoute === 'developer') {
            return $tab === 'developer';
        }

        $groups = AdminTabResolver::configGroupKeys('setting');
        if (empty($groups)) {
            $groups = array('main', 'customer', 'display', 'seo', 'mail');
        }

        return in_array($tab, $groups, true);
    }
}
