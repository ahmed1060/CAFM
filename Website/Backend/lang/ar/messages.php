<?php

return [
    'app' => [
        'update_required' => 'هذا الإصدار من التطبيق لم يعد يعمل. يرجى تحديثه والمحاولة مرة أخرى.',
    ],
    'import' => [
        'made_for_site' => 'هذا الملف خاص بموقع «:file_site» وليس «:site». اختر «:file_site» لاستيراده، أو نزّل نموذج «:site» واملأه.',
        'made_for_another_site' => 'هذا الملف خاص بموقع آخر. نزّل نموذج «:site» واملأه.',
    ],
    'site' => [
        'created_successfully' => 'تم إنشاء الموقع بنجاح',
        'updated_successfully' => 'تم تحديث الموقع بنجاح',
        'deleted_successfully' => 'تم حذف الموقع بنجاح',
        'not_found' => 'الموقع غير موجود',
        'manager_assigned_successfully' => 'تم تعيين مدير الموقع بنجاح',
    ],
    'zone' => [
        'created_successfully' => 'تم إنشاء المنطقة بنجاح',
        'updated_successfully' => 'تم تحديث المنطقة بنجاح',
        'deleted_successfully' => 'تم حذف المنطقة بنجاح',
        'not_found' => 'المنطقة غير موجودة',
    ],
    'building' => [
        'created_successfully' => 'تم إنشاء المبنى بنجاح',
        'updated_successfully' => 'تم تحديث المبنى بنجاح',
        'deleted_successfully' => 'تم حذف المبنى بنجاح',
        'not_found' => 'المبنى غير موجود',
    ],
    'department' => [
        'created_successfully' => 'تم إنشاء القسم بنجاح',
        'updated_successfully' => 'تم تحديث القسم بنجاح',
        'deleted_successfully' => 'تم حذف القسم بنجاح',
        'not_found' => 'القسم غير موجود',
    ],
    'user' => [
        'sign_in_unlocked' => 'يمكن للمستخدم تسجيل الدخول الآن',
        'permissions_updated' => 'تم حفظ صلاحيات المستخدم.',
        'super_admin_has_all' => 'مدير المنصة لديه كل الصلاحيات بالفعل.',
        'created_successfully' => 'تم إنشاء المستخدم بنجاح',
        'updated_successfully' => 'تم تحديث المستخدم بنجاح',
        'deleted_successfully' => 'تم حذف المستخدم بنجاح',
        'not_found' => 'المستخدم غير موجود',
    ],
    'company' => [
        'max_sites_reached' => 'وصلت الشركة إلى الحد الأقصى لعدد المواقع (:max).',
        'max_assets_reached' => 'وصلت الشركة إلى الحد الأقصى لعدد الأصول (:max). العدد الحالي: :current.',
        'max_users_reached' => 'وصلت الشركة إلى الحد الأقصى لعدد المستخدمين (:max).',
    ],
    'corrective' => [
        'deleted' => 'تم حذف الطلب، وبياناته محفوظة في سجل النشاط.',
        'parts_still_out' => 'لا يمكن حذف هذا الطلب لأن قطع غيار صُرفت عليه ولم تُرجع. يمكنك إغلاقه بدلاً من ذلك.',
    ],
    'incident' => [
        'building_not_at_site' => 'يجب أن يكون المبنى في موقع الحادث نفسه.',
        'floor_not_in_building' => 'يجب أن يكون الطابق داخل المبنى المختار.',
    ],
];
