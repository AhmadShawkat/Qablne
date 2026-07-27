<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Model names
    |--------------------------------------------------------------------------
    */
    'models' => [
        'appointment' => 'Appointment',
    ],

    /*
    |--------------------------------------------------------------------------
    | Validation messages
    |--------------------------------------------------------------------------
    */
    'validation' => [
        'provider_id_required'       => 'The :model provider is required.',
        'provider_id_exists'         => 'The selected :model provider does not exist.',
        'date_required'              => 'The :model date is required.',
        'date_date'                  => 'The :model date must be a valid date.',
        'start_time_required'        => 'The :model start time is required.',
        'start_time_format'          => 'The :model start time must follow the format HH:MM.',
        'end_time_required'          => 'The :model end time is required.',
        'end_time_format'            => 'The :model end time must follow the format HH:MM.',
        'end_time_after'             => 'The :model end time must be after the start time.',
        'notes_max'                  => 'The :model notes may not be greater than 1000 characters.',
        'meeting_link_required'      => 'The :model meeting link is required.',
        'meeting_link_url'           => 'The :model meeting link must be a valid URL.',
        'cancellation_note_max'      => 'The :model cancellation note may not be greater than 1000 characters.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Success messages
    |--------------------------------------------------------------------------
    */
    'success' => [
        'appointment_index'     => 'Appointments retrieved successfully.',
        'appointment_show'      => 'Appointment retrieved successfully.',
        'appointment_created'   => 'Appointment booked successfully.',
        'appointment_confirmed' => 'Appointment confirmed successfully.',
        'appointment_cancelled' => 'Appointment cancelled successfully.',
        'appointment_completed' => 'Appointment marked as completed.',
        'payment_confirmed'     => 'Payment confirmed.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Error messages
    |--------------------------------------------------------------------------
    */
    'error' => [
        'appointment_not_pending'       => 'Only pending appointments can be confirmed.',
        'appointment_not_cancellable'   => 'This appointment cannot be cancelled.',
        'appointment_must_be_confirmed' => 'Only confirmed appointments can be marked as completed.',
        'appointment_must_be_completed' => 'Only completed appointments can receive payment confirmation.',
        'payment_already_confirmed'     => 'Payment has already been confirmed for this appointment.',
    ],

];
