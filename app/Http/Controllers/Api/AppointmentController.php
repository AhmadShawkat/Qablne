<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelAppointmentRequest;
use App\Http\Requests\CompleteAppointmentRequest;
use App\Http\Requests\ConfirmAppointmentRequest;
use App\Http\Requests\CreateAppointmentRequest;
use App\Http\Requests\ListAppointmentsRequest;
use App\Http\Requests\PaymentAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\AppointmentService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    use HasPagination;

    public function __construct(protected AppointmentService $service) {}

    public function index(ListAppointmentsRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Appointment::class);

        $appointments = $this->service->getForUser(
            $request->user(),
            $request->validated(),
            $this->perPage($request)
        );

        $appointments->through(
            fn (Appointment $appointment) => AppointmentResource::make($appointment)
                ->resolve($request)
        );

        return $this->success($appointments, trans('appointments.success.appointment_index'));
    }

    public function show(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('view', $appointment);

        return $this->success(
            AppointmentResource::make($this->service->getDetails($appointment))->resolve($request),
            trans('appointments.success.appointment_show')
        );
    }

    public function store(CreateAppointmentRequest $request): JsonResponse
    {
        $this->authorize('create', Appointment::class);
        $data = $request->validated();
        $data['student_id'] = $request->user()->id;

        return $this->created(
            AppointmentResource::make($this->service->create($data))->resolve($request),
            trans('appointments.success.appointment_created')
        );
    }

    public function confirm(
        ConfirmAppointmentRequest $request,
        Appointment $appointment
    ): JsonResponse {
        $this->authorize('confirm', $appointment);

        return $this->success(
            AppointmentResource::make(
                $this->service->confirm($appointment, $request->validated())
            )->resolve($request),
            trans('appointments.success.appointment_confirmed')
        );
    }

    public function cancel(
        CancelAppointmentRequest $request,
        Appointment $appointment
    ): JsonResponse {
        $this->authorize('cancel', $appointment);

        return $this->success(
            AppointmentResource::make(
                $this->service->cancel(
                    $appointment,
                    $request->validated('cancellation_note'),
                    $request->user()->id
                )
            )->resolve($request),
            trans('appointments.success.appointment_cancelled')
        );
    }

    public function complete(
        CompleteAppointmentRequest $request,
        Appointment $appointment
    ): JsonResponse {
        $this->authorize('complete', $appointment);

        return $this->success(
            AppointmentResource::make($this->service->complete($appointment))->resolve($request),
            trans('appointments.success.appointment_completed')
        );
    }

    public function payment(
        PaymentAppointmentRequest $request,
        Appointment $appointment
    ): JsonResponse {
        $this->authorize('payment', $appointment);

        return $this->success(
            AppointmentResource::make($this->service->payment($appointment))->resolve($request),
            trans('appointments.success.payment_confirmed')
        );
    }

    public function noShow(
        Request $request,
        Appointment $appointment
    ): JsonResponse {
        $this->authorize('noShow', $appointment);

        return $this->success(
            AppointmentResource::make($this->service->markNoShow($appointment))->resolve($request),
            trans('appointments.success.appointment_no_show')
        );
    }
}
