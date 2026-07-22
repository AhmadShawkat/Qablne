<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateAppointmentRequest;
use App\Http\Requests\ConfirmAppointmentRequest;
use App\Http\Requests\CancelAppointmentRequest;
use App\Http\Requests\CompleteAppointmentRequest;
use App\Http\Requests\PaymentAppointmentRequest;
use App\Models\Appointment;
use App\Services\AppointmentService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    use HasPagination;

    public function __construct(protected AppointmentService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Appointment::class);
        $user = $request->user();

        $query = Appointment::with(['provider', 'student']);
        if ($user->isStudent()) {
            $query->where('student_id', $user->id);
        } elseif ($user->isProvider()) {
            $query->where('provider_id', $user->provider->id);
        }

        $perPage = $this->perPage($request);
        $appointments = $query->paginate($perPage);

        return $this->success($appointments, trans('messages.success.appointment_index'));
    }

    public function show(Appointment $appointment): JsonResponse
    {
        $this->authorize('view', $appointment);
        $appointment->load(['provider', 'student']);
        return $this->success($appointment, trans('messages.success.appointment_show'));
    }

    public function store(CreateAppointmentRequest $request): JsonResponse
    {
        $this->authorize('create', Appointment::class);
        $data = $request->validated();
        $data['student_id'] = $request->user()->id;

        $appointment = $this->service->create($data);

        return $this->created($appointment, trans('messages.success.appointment_created'));
    }

    public function confirm(ConfirmAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('confirm', $appointment);
        $appointment = $this->service->confirm($appointment, $request->validated());
        return $this->success($appointment, trans('messages.success.appointment_confirmed'));
    }

    public function cancel(CancelAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('cancel', $appointment);
        $appointment = $this->service->cancel(
            $appointment,
            $request->validated()['cancellation_note'] ?? null,
            $request->user()->id
        );
        return $this->success($appointment, trans('messages.success.appointment_cancelled'));
    }

    public function complete(CompleteAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('complete', $appointment);
        $appointment = $this->service->complete($appointment);
        return $this->success($appointment, trans('messages.success.appointment_completed'));
    }

    public function payment(PaymentAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('payment', $appointment);
        $appointment = $this->service->payment($appointment);
        return $this->success($appointment, trans('messages.success.payment_confirmed'));
    }
}
