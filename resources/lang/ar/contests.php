<?php

return [
    'registered' => 'تم تسجيلك في هذه المسابقة.',
    'already_registered' => 'أنت مسجّل بالفعل في هذه المسابقة.',
    'team_registration_required' => 'هذه مسابقة فرق؛ سجّل فريقاً بدلاً من ذلك.',
    'problem_already_added' => 'هذه المسألة موجودة بالفعل في هذه المسابقة.',
    'alias_taken' => 'حرف المسألة هذا مستخدم بالفعل في هذه المسابقة.',
    'problem_not_found' => 'لا توجد مسألة بهذا الحرف في هذه المسابقة.',
    'problems_locked' => 'مسائل المسابقة غير متاحة بعد.',
    'validation' => [
        'title_required' => 'عنوان :model مطلوب.',
        'title_max' => 'يجب ألا يتجاوز عنوان :model 255 حرفاً.',
        'starts_at_required' => 'وقت بدء :model مطلوب.',
        'starts_at_future' => 'يجب أن يكون وقت بدء :model الآن أو في المستقبل.',
        'ends_at_required' => 'وقت انتهاء :model مطلوب.',
        'ends_after_start' => 'يجب أن يكون وقت انتهاء :model بعد وقت البدء.',
        'freeze_integer' => 'يجب أن تكون دقائق تجميد :model عدداً صحيحاً.',
        'freeze_exceeds_duration' => 'لا يمكن أن تتجاوز فترة تجميد :model مدة المسابقة.',
        'penalty_integer' => 'يجب أن تكون عقوبة :model عدداً صحيحاً.',
        'status_in' => 'حالة :model المحددة غير صالحة.',
        'question_id_required' => 'المسألة مطلوبة.',
        'question_id_exists' => 'المسألة المحددة غير موجودة.',
        'alias_format' => 'يجب أن يكون حرف المسألة من 1 إلى 3 أحرف.',
        'points_integer' => 'يجب أن تكون نقاط :model عدداً صحيحاً.',
        'points_min' => 'يجب أن تكون نقاط :model 1 على الأقل.',
    ],
];
