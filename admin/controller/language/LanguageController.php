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

namespace Dou\Admin\Controller\Language;

use Dou\Admin\Controller\BaseController;
use Dou\Admin\Request\Language\LanguageFormRequest;
use Dou\Admin\Service\Language\LanguageService;
use Dou\Admin\Service\Setting\SettingService;
use Dou\Core\Facade\DB;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Foundation\Exception\DomainException;
use Dou\Core\Web\Http\Request;
use Dou\Core\Web\Http\Response;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 后台语言管理控制器
 */
class LanguageController extends BaseController
{
    /** @var LanguageService */
    private $languageService;

    /** @var SettingService */
    private $settingService;

    /**
     * @param LanguageService $languageService
     * @param SettingService $settingService
     */
    public function __construct(LanguageService $languageService, SettingService $settingService)
    {
        $this->languageService = $languageService;
        $this->settingService = $settingService;
    }

    /**
     * @return Response
     */
    public function index()
    {
        return $this->view('language.htm', [
            'ur_here' => lang('language'),
            'page_actions' => array(
                array('href' => route('admin.language.create'), 'text' => lang('language_create'), 'style' => 'add'),
            ),
            'rec' => 'default',
            'language_list' => $this->languageService->buildLanguageListRows(),
        ]);
    }

    /**
     * @return Response
     */
    public function create()
    {
        return $this->view('language.htm', [
            'ur_here' => lang('language_create'),
            'page_actions' => array(
                array('href' => route('admin.language'), 'text' => lang('language'), 'style' => ''),
            ),
            'rec' => 'create',
            'language_pack' => $this->languageService->getLanguagePack(),
            'language' => $this->languageService->buildLanguageCreateData(),
            'currency_list' => $this->languageService->buildCurrencyOptions(),
            'currency_base' => $this->languageService->buildCurrencyBase(),
            'currency_decimal_list' => array(0, 1, 2),
        ]);
    }

    /**
     * @param LanguageFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function store(LanguageFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();
        $files = isset($_FILES['site_logo']) ? $_FILES['site_logo'] : array();
        $newId = $this->languageService->insert($data, $files);
        return redirect(route('admin.language.edit', array('id' => $newId)))
            ->with('success', lang('language_create') . lang('success'), route('admin.language'), lang('back_to_list'));
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function edit(Request $request)
    {
        $languageId = $request->integer('id', 0);
        $language = DB::table('language')->where('id', $languageId)->find();
        if (!$language) {
            throw new DomainException(lang('illegal'), route('admin.language'));
        }
        $language['language_id'] = (int) $language['id'];
        $language['site_logo'] = 'theme/' . Config::get('site.site_theme', '') . '/images/' . $this->languageService->siteLogoForLang($language['language_pack']);
        $language = $this->languageService->decorateCurrencyState($language);

        return $this->view('language.htm', [
            'ur_here' => lang('language_edit'),
            'page_actions' => array(
                array('href' => route('admin.language'), 'text' => lang('language'), 'style' => ''),
            ),
            'rec' => 'edit',
            'language_pack' => $this->languageService->getLanguagePack($language['language_pack']),
            'item_id' => $languageId,
            'language' => $language,
            'currency_list' => $this->languageService->buildCurrencyOptions(),
            'currency_base' => $this->languageService->buildCurrencyBase(),
            'currency_decimal_list' => array(0, 1, 2),
        ]);
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function system(Request $request)
    {
        $languagePack = $request->languagePack('language_pack');
        $languageId = DB::table('language')->where('language_pack', $languagePack)->value('id');
        $language = DB::table('language')->where('id', intval($languageId))->find();
        $language['language_id'] = (int) $language['id'];
        $language['site_logo'] = 'theme/' . Config::get('site.site_theme', '') . '/images/' . $this->languageService->siteLogoForLang($language['language_pack']);
        $language = $this->languageService->decorateCurrencyState($language);

        // 数据源与主设置页同源（admin/menu/tab/setting.php 一组声明），语言包列表高亮当前语言
        $tabContext = $this->settingService->buildTabNavContext();
        $tabContext['lang_list'] = language()->buildLangList($languagePack);

        return $this->view('language.htm', [
            'ur_here' => lang('language_edit'),
            'page_actions' => array(
                array('href' => route('admin.language'), 'text' => lang('language'), 'style' => ''),
            ),
            'rec' => 'system',
            // system 页不属于 resource 的 create/edit 动作，AdminResolver 不会自动装配表单目标，需在此显式指定
            'form_action' => route('admin.language.update', array('id' => $languageId)),
            'form_method' => 'PUT',
            'language_pack' => $this->languageService->getLanguagePack($language['language_pack']),
            'item_id' => $languageId,
            'language' => $language,
            'currency_list' => $this->languageService->buildCurrencyOptions(),
            'currency_base' => $this->languageService->buildCurrencyBase(),
            'currency_decimal_list' => array(0, 1, 2),
        ] + $tabContext);
    }

    /**
     * @param LanguageFormRequest $formRequest
     * @param Request $request
     * @return Response
     */
    public function update(LanguageFormRequest $formRequest, Request $request)
    {
        $data = $formRequest->validated();
        $files = isset($_FILES['site_logo']) ? $_FILES['site_logo'] : array();
        $systemUrl = $this->languageService->update($data, $files);
        if ($systemUrl !== '') {
            return redirect($systemUrl)->with('success', lang('language_edit') . lang('succes'));
        }
        return redirect(route('admin.language.edit', array('id' => (int) $data['language_id'])))
            ->with('success', lang('language_edit') . lang('succes'), route('admin.language'), lang('back_to_list'));
    }

    /**
     * @param Request $request
     * @return Response
     */
    public function destroy(Request $request)
    {
        $languageId = $request->integer('id', 0);
        if ($languageId <= 0) {
            throw new DomainException(lang('illegal'), route('admin.language'));
        }
        $result = $this->languageService->delete($languageId, (array) $request->post());
        return $this->respondDeleteResult($result);
    }
}
