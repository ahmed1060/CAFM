<?php

namespace App\Traits;

use App\QueryBuilders\BaseQueryBuilder;

trait UseBaseQueryBuilder
{
    /**
     * Return base query builder instance.
     *
     * @param                            $query
     *
     * @return \App\QueryBuilders\BaseQueryBuilder
     */
    public function newEloquentBuilder($query): BaseQueryBuilder
    {
        return new BaseQueryBuilder($query);
    }
}
