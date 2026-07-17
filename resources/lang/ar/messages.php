<?php

return [
    'retrieved'      => 'تم استرجاع :model بنجاح',
    'list_retrieved' => 'تم استرجاع قائمة :model بنجاح',
    'creation_form'  => 'تم استرجاع نموذج إنشاء :model بنجاح',
    'created'        => 'تم إنشاء :model بنجاح',
    'updated'        => 'تم تحديث :model بنجاح',
    'deleted'        => 'تم حذف :model بنجاح',

    'validation' => [
        'name_required' => 'اسم :model مطلوب',
        'name_string'   => 'يجب أن يكون اسم :model نصًا',
        'name_max'      => 'يجب ألا يتجاوز اسم :model 255 حرفًا',
        'name_unique'   => 'يوجد :model بهذا الاسم مسبقًا',

        'email_required' => 'البريد الإلكتروني لـ :model مطلوب',
        'email_email'    => 'يجب أن يكون البريد الإلكتروني لـ :model صحيحًا',
        'email_unique'   => 'هذا البريد الإلكتروني لـ :model مستخدم مسبقًا',

        'password_required' => 'كلمة المرور لـ :model مطلوبة',

        'role_required' => 'الدور لـ :model مطلوب',
        'role_enum'     => 'الدور المحدد لـ :model غير صالح',

        'status_required' => 'الحالة لـ :model مطلوبة',
        'status_enum'    => 'الحالة المحددة لـ :model غير صالحة',

        'website_url'   => 'يجب أن يكون رابط موقع :model صحيحًا',
        'website_max'   => 'يجب ألا يتجاوز رابط موقع :model 500 حرفًا',
        'logo_path_string' => 'يجب أن يكون مسار شعار :model نصًا',
        'logo_path_max' => 'يجب ألا يتجاوز مسار شعار :model 500 حرفًا',
    ],
];
