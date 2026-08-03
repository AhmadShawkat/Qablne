<?php

return [
    'validation' => [
        'name_max' => 'يجب ألا يزيد اسم :model عن 100 حرف.',
        'iso_code_required' => 'رمز ISO لـ :model مطلوب.',
        'iso_code_string' => 'يجب أن يكون رمز ISO لـ :model نصاً.',
        'iso_code_size' => 'يجب أن يتكون رمز ISO لـ :model من حرفين بالضبط.',
        'iso_code_format' => 'يجب أن يحتوي رمز ISO لـ :model على حرفين.',
        'iso_code_unique' => 'يوجد :model بهذا الرمز مسبقاً.',
        'dial_code_required' => 'رمز الاتصال لـ :model مطلوب.',
        'dial_code_string' => 'يجب أن يكون رمز الاتصال لـ :model نصاً.',
        'dial_code_max' => 'يجب ألا يزيد رمز الاتصال لـ :model عن 6 أحرف.',
        'dial_code_format' => 'يجب أن يبدأ رمز الاتصال لـ :model بعلامة + وأن يحتوي على أرقام فقط.',
    ],
];
