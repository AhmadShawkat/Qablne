<?php

return [
    'available_slots_retrieved' => 'Available appointment slots retrieved successfully',
    'errors' => [
        'availability_overlaps' => 'This availability rule overlaps an existing rule.',
        'provider_inactive' => 'This provider is not currently accepting appointments.',
    ],
    'validation' => [
        'is_recurring_required' => 'The recurring flag is required',
        'is_recurring_boolean' => 'The recurring flag must be true or false',
        'start_time_required' => 'The start time is required',
        'start_time_date_format' => 'The start time must be in the format H:i',
        'end_time_required' => 'The end time is required',
        'end_time_date_format' => 'The end time must be in the format H:i',
        'end_time_after' => 'The end time must be later than the start time',
        'day_of_week_required_if' => 'The day of the week is required when the slot is recurring',
        'day_of_week_prohibited_if' => 'The day of the week is not allowed for a one-time rule.',
        'day_of_week_integer' => 'The day of the week must be an integer',
        'day_of_week_between' => 'The day of the week must be between 0 and 6',
        'specific_date_required_if' => 'The specific date is required when the slot is not recurring',
        'specific_date_prohibited_if' => 'The specific date is not allowed for a recurring rule.',
        'specific_date_date' => 'The specific date must be a valid date',
        'specific_date_format' => 'The specific date must use the Y-m-d format.',
        'specific_date_future' => 'The :model specific date must be after today.',
        'from_date_required' => 'The :model start date is required.',
        'from_date_format' => 'The :model start date must use the Y-m-d format.',
        'to_date_required' => 'The :model end date is required.',
        'to_date_format' => 'The :model end date must use the Y-m-d format.',
        'to_date_after_or_equal' => 'The :model end date must be on or after the start date.',
        'available_slots_from_date_future' => 'The availability range cannot start before today.',
        'available_slots_to_date_range' => 'The availability range cannot extend beyond the next 60 days.',
    ],
];
