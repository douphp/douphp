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

namespace Dou\Admin\Request\Product;

use Dou\Admin\Request\Concerns\HasMetadataRules;
use Dou\Core\Foundation\Configuration\Config;
use Dou\Core\Web\Http\FormRequest;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 商品表单请求（按场景复用）。
 */
class ProductFormRequest extends FormRequest
{
    use HasMetadataRules;

    /**
     * 提供校验数据源（在父类 POST 数据基础上按场景补充字段）。
     *
     * 说明：
     * - 默认仅校验 POST 数据；更新场景下，id 常在路由/查询参数中传入，
     *   这里将其合并到校验数据，确保 rules() 中的 id 规则可被正确触发。
     * - 该方法只负责“组装待校验数据”，不做业务处理。
     *
     * @return array
     */
    protected function validationData()
    {
        $data = parent::validationData();

        // action 名（update）作为 scene 传给容器，用于区分场景
        if ($this->scene === 'update' && !isset($data['id']) && request()) {
            $data['id'] = request()->integer('id', 0);
        }

        return $data;
    }

    /**
     * 表单规则（请求层）：
     * - 定义输入校验规则（required/integer/price/date_format 等）。
     * - 同时作为 FormRequest::validated() 的字段白名单键集合。
     *
     * 与 Product::$fillable 的分工：
     * - fillable 负责“哪些字段允许入库”（持久化层）。
     * - rules 负责“哪些输入可被接收与校验”（请求层，可包含不入库的控制参数）。
     *
     * @return array
     */
    public function rules()
    {
        $rules = array(
            'category_id' => 'required|integer',
            'brand_id' => 'integer',
            'title' => 'required|max:150',
            'slug' => '',
            'price' => 'required|price',
            'level_price' => '',
            'promote_price' => 'price',
            'stock' => 'integer',
            'content' => '',
            'point' => 'integer',
            'keywords' => '',
            'description' => '',
            'sort' => 'integer',
            'created_at' => 'required|date',
            // 仅用于处理内容中远程图片本地化的行为开关，不是 product 表字段
            'content_remote_image_local' => 'boolean',
            // 主图删除标记：随主表单提交后由 Service 清空字段并回收旧图
            'image_delete' => '',
            'draft_token' => '',
            'language_draft' => '',
            // 规格选项：新增页随表单提交的选项行与选项值译文（嵌套数组由服务层校验）
            'attribute_value' => '',
            'attribute_value_lang' => '',
        );

        if ($this->scene === 'store') {
            $rules['draft_token'] = 'required|max:64';
        }

        if ($this->scene === 'update') {
            $rules['id'] = 'required|integer|min_value:1';
        }

        if (!empty(Config::get('features.slug', false))) {
            $rules['slug'] = $this->scene === 'update'
                ? 'required|slug|unique:product,slug,id'
                : 'required|slug|unique:product,slug';
        }

        return array_merge($rules, $this->metadataRules());
    }
}
