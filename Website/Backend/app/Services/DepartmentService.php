<?php

namespace App\Services;

use App\Models\Department;
use App\Repositories\DepartmentRepository;

class DepartmentService extends BaseService
{
    /**
     * Department service constructor.
     *
     * @param  \App\Repositories\DepartmentRepository $departmentRepository
     */
    public function __construct(
        private DepartmentRepository $departmentRepository
    ) {
        parent::__construct($departmentRepository);
    }
}
