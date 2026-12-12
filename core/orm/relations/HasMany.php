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
 * 一对多关系：关联模型持外键（foreignKey）指向父模型的键（localKey）。
 */
class HasMany extends Relation
{
    /**
     * @param array $models
     * @return void
     */
    public function addEagerConstraints(array $models)
    {
        $this->eagerKeys = $this->collectKeys($models, $this->localKey);
    }

    /**
     * @return Collection
     */
    public function getEager()
    {
        if (empty($this->eagerKeys)) {
            return $this->related->newCollection(array());
        }
        $query = $this->related->newQuery()->whereIn($this->foreignKey, $this->eagerKeys);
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
            $dictionary[(string) $result->getRawAttribute($this->foreignKey)][] = $result;
        }

        foreach ($models as $model) {
            if (!($model instanceof Model)) {
                continue;
            }
            $local = (string) $model->getRawAttribute($this->localKey);
            $items = isset($dictionary[$local]) ? $dictionary[$local] : array();
            $model->setRelation($name, $this->related->newCollection($items));
        }
    }

    /**
     * @return Collection
     */
    public function getResults()
    {
        $local = $this->parent->getRawAttribute($this->localKey);
        if ($local === null || $local === '') {
            return $this->related->newCollection(array());
        }
        $query = $this->related->newQuery()->where($this->foreignKey, $local);
        $this->applyEagerOptions($query);

        return $query->get();
    }
}
