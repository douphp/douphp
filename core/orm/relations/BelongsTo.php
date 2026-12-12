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

namespace Dou\Core\Orm\Relations;

use Dou\Core\Orm\Collection;
use Dou\Core\Orm\Model;

if (!defined('IN_DOUCO')) {
    die('Hacking attempt');
}

/**
 * 从属关系：父模型持外键（foreignKey），指向关联模型的键（localKey 即 ownerKey）。
 * 例：ArticleModel->belongsTo(CategoryModel, 'category_id')。
 */
class BelongsTo extends Relation
{
    /**
     * @param array $models
     * @return void
     */
    public function addEagerConstraints(array $models)
    {
        $this->eagerKeys = $this->collectKeys($models, $this->foreignKey);
    }

    /**
     * @return Collection
     */
    public function getEager()
    {
        if (empty($this->eagerKeys)) {
            return $this->related->newCollection(array());
        }
        $query = $this->related->newQuery()->whereIn($this->localKey, $this->eagerKeys);
        $this->applyEagerOptions($query);

        return $query->get();
    }

    /**
     * @param array $models
     * @param Collection $results
     * @param string $name
     * @return void
     */
    public function match(array $models, $results, $name)
    {
        $dictionary = array();
        foreach ($results->all() as $result) {
            $dictionary[(string) $result->getRawAttribute($this->localKey)] = $result;
        }

        foreach ($models as $model) {
            if (!($model instanceof Model)) {
                continue;
            }
            $foreign = $model->getRawAttribute($this->foreignKey);
            $value = ($foreign !== null && isset($dictionary[(string) $foreign])) ? $dictionary[(string) $foreign] : null;
            $model->setRelation($name, $value);
        }
    }

    /**
     * @return Model|null
     */
    public function getResults()
    {
        $foreign = $this->parent->getRawAttribute($this->foreignKey);
        if ($foreign === null || $foreign === '') {
            return null;
        }
        $query = $this->related->newQuery()->where($this->localKey, $foreign);
        $this->applyEagerOptions($query);

        return $query->first();
    }
}
