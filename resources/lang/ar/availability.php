<?php

return [
    'available_slots_retrieved' => 'تم استرجاع مواعيد الحجز المتاحة بنجاح',
    'errors' => [
        'availability_overlaps' => 'تتداخل قاعدة الإتاحة هذه مع قاعدة موجودة.',
        'provider_inactive' => 'مقدم الخدمة لا يستقبل حجوزات حالياً.',
    ],
    'validation' => [
        'is_recurring_required' => 'حقل التكرار مطلوب',
        'is_recurring_boolean' => 'يجب أن تكون علامة التكرار صحيحة أو خاطئة',
        'start_time_required' => 'وقت البداية مطلوب',
        'start_time_date_format' => 'يجب أن يكون وقت البداية بالتنسيق H:i',
        'end_time_required' => 'وقت النهاية مطلوب',
        'end_time_date_format' => 'يجب أن يكون وقت النهاية بالتنسيق H:i',
        'end_time_after' => 'يجب أن يكون وقت النهاية بعد وقت البداية',
        'day_of_week_required_if' => 'اليوم مطلوب عندما تكون الفترة متكررة',
        'day_of_week_prohibited_if' => 'لا يسمح بيوم الأسبوع لقاعدة إتاحة لمرة واحدة.',
        'day_of_week_integer' => 'يجب أن يكون اليوم عددًا صحيحًا',
        'day_of_week_between' => 'يجب أن يكون اليوم بين 0 و 6',
        'specific_date_required_if' => 'التاريخ المحدد مطلوب عندما لا تكون الفترة متكررة',
        'specific_date_prohibited_if' => 'لا يسمح بالتاريخ المحدد لقاعدة إتاحة متكررة.',
        'specific_date_date' => 'يجب أن يكون التاريخ المحدد صحيحًا',
        'specific_date_format' => 'يجب أن يكون التاريخ المحدد بالتنسيق Y-m-d.',
        'specific_date_future' => 'يجب أن يكون التاريخ المحدد لـ :model بعد اليوم.',
        'from_date_required' => 'تاريخ بداية :model مطلوب.',
        'from_date_format' => 'يجب أن يكون تاريخ بداية :model بالتنسيق Y-m-d.',
        'to_date_required' => 'تاريخ نهاية :model مطلوب.',
        'to_date_format' => 'يجب أن يكون تاريخ نهاية :model بالتنسيق Y-m-d.',
        'to_date_after_or_equal' => 'يجب أن يكون تاريخ نهاية :model في أو بعد تاريخ البداية.',
        'available_slots_from_date_future' => 'لا يمكن أن يبدأ نطاق الإتاحة قبل اليوم.',
        'available_slots_to_date_range' => 'لا يمكن أن يمتد نطاق الإتاحة إلى أكثر من 60 يوماً قادمة.',
    ],
];
