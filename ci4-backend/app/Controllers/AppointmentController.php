<?php

namespace App\Controllers;

use App\Models\AppointmentModel;
use App\Models\ServiceModel;

class AppointmentController extends BaseController
{
    protected $appointmentModel;
    protected $serviceModel;
    
    public function __construct()
    {
        $this->appointmentModel = new AppointmentModel();
        $this->serviceModel = new ServiceModel();
    }

    /**
     * Get all appointments for current user (or all if admin)
     */
    public function index()
    {
        $user = $this->request->user ?? null;
        
        if (!$user) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Usuario no autenticado'
                ]);
        }
        
        // Si es admin, puede ver todas las citas
        $userId = ($user['role'] === 'admin') ? null : $user['id'];
        
        $appointments = $this->appointmentModel->getAppointmentsWithDetails($userId);
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'data' => $appointments
            ]);
    }

    /**
     * Get single appointment
     */
    public function show($id)
    {
        $user = $this->request->user ?? null;
        
        if (!$user) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Usuario no autenticado'
                ]);
        }
        
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Cita no encontrada'
                ]);
        }
        
        // Verificar permisos: solo el dueño o admin puede ver la cita
        if ($user['role'] !== 'admin' && $appointment['user_id'] != $user['id']) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => 'No tiene permisos para ver esta cita'
                ]);
        }
        
        // Obtener detalles adicionales
        $db = \Config\Database::connect();
        $appointmentDetails = $db->table('appointments')
            ->select('appointments.*, users.name as user_name, users.email as user_email, 
                     services.name as service_name, services.duration, services.price, services.description')
            ->join('users', 'users.id = appointments.user_id')
            ->join('services', 'services.id = appointments.service_id')
            ->where('appointments.id', $id)
            ->get()
            ->getRowArray();
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'data' => $appointmentDetails
            ]);
    }

    /**
     * Create new appointment
     */
    public function store()
    {
        $user = $this->request->user ?? null;
        
        if (!$user) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Usuario no autenticado'
                ]);
        }
        
        // Validar datos de entrada
        $rules = [
            'service_id' => [
                'label'  => 'Servicio',
                'rules'  => 'required|integer|greater_than[0]',
                'errors' => [
                    'required' => 'El servicio es requerido',
                    'integer' => 'ID de servicio inválido'
                ]
            ],
            'appointment_date' => [
                'label'  => 'Fecha',
                'rules'  => 'required|valid_date',
                'errors' => [
                    'required' => 'La fecha es requerida',
                    'valid_date' => 'Fecha inválida'
                ]
            ],
            'start_time' => [
                'label'  => 'Hora de inicio',
                'rules'  => 'required|valid_time',
                'errors' => [
                    'required' => 'La hora de inicio es requerida',
                    'valid_time' => 'Hora de inicio inválida'
                ]
            ],
            'notes' => [
                'label'  => 'Notas',
                'rules'  => 'permit_empty|max_length[500]',
                'errors' => [
                    'max_length' => 'Las notas no pueden exceder 500 caracteres'
                ]
            ]
        ];

        if (!$this->validate($rules)) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error de validación',
                    'errors' => $this->validator->getErrors()
                ]);
        }
        
        $serviceId = (int)$this->request->getPost('service_id');
        $appointmentDate = $this->request->getPost('appointment_date');
        $startTime = $this->request->getPost('start_time');
        $notes = $this->request->getPost('notes') ?? null;
        
        // No permitir fechas en el pasado
        if ($appointmentDate < date('Y-m-d')) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'No se pueden reservar citas en fechas pasadas'
                ]);
        }
        
        // Obtener información del servicio
        $service = $this->serviceModel->find($serviceId);
        
        if (!$service) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Servicio no encontrado'
                ]);
        }
        
        // Calcular hora de fin
        $endTime = $this->appointmentModel->calculateEndTime($startTime, $service['duration']);
        
        // Verificar si hay solapamiento
        if ($this->appointmentModel->hasOverlap($appointmentDate, $startTime, $endTime)) {
            return $this->response
                ->setStatusCode(409)
                ->setJSON([
                    'success' => false,
                    'message' => 'El horario seleccionado no está disponible. Ya existe una cita en ese período.'
                ]);
        }
        
        // Preparar datos para guardar
        $data = [
            'user_id' => $user['id'],
            'service_id' => $serviceId,
            'appointment_date' => $appointmentDate,
            'start_time' => $startTime . ':00',
            'end_time' => $endTime,
            'status' => 'pending',
            'notes' => $notes
        ];
        
        if (!$this->appointmentModel->insert($data)) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al crear la cita',
                    'errors' => $this->appointmentModel->errors()
                ]);
        }
        
        $appointmentId = $this->appointmentModel->getInsertID();
        $data['id'] = $appointmentId;
        
        return $this->response
            ->setStatusCode(201)
            ->setJSON([
                'success' => true,
                'message' => 'Cita creada exitosamente',
                'data' => $data
            ]);
    }

    /**
     * Update appointment
     */
    public function update($id)
    {
        $user = $this->request->user ?? null;
        
        if (!$user) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Usuario no autenticado'
                ]);
        }
        
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Cita no encontrada'
                ]);
        }
        
        // Verificar permisos: solo el dueño o admin puede modificar
        if ($user['role'] !== 'admin' && $appointment['user_id'] != $user['id']) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => 'No tiene permisos para modificar esta cita'
                ]);
        }
        
        // No permitir modificar citas canceladas o completadas
        if (in_array($appointment['status'], ['cancelled', 'completed'])) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'No se puede modificar una cita ' . $appointment['status']
                ]);
        }
        
        // Validar datos de entrada
        $rules = [
            'service_id' => [
                'label'  => 'Servicio',
                'rules'  => 'required|integer|greater_than[0]',
                'errors' => [
                    'required' => 'El servicio es requerido',
                    'integer' => 'ID de servicio inválido'
                ]
            ],
            'appointment_date' => [
                'label'  => 'Fecha',
                'rules'  => 'required|valid_date',
                'errors' => [
                    'required' => 'La fecha es requerida',
                    'valid_date' => 'Fecha inválida'
                ]
            ],
            'start_time' => [
                'label'  => 'Hora de inicio',
                'rules'  => 'required|valid_time',
                'errors' => [
                    'required' => 'La hora de inicio es requerida',
                    'valid_time' => 'Hora de inicio inválida'
                ]
            ],
            'notes' => [
                'label'  => 'Notas',
                'rules'  => 'permit_empty|max_length[500]',
                'errors' => [
                    'max_length' => 'Las notas no pueden exceder 500 caracteres'
                ]
            ]
        ];

        if (!$this->validate($rules)) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error de validación',
                    'errors' => $this->validator->getErrors()
                ]);
        }
        
        $serviceId = (int)$this->request->getPost('service_id');
        $appointmentDate = $this->request->getPost('appointment_date');
        $startTime = $this->request->getPost('start_time');
        $notes = $this->request->getPost('notes') ?? null;
        
        // No permitir fechas en el pasado
        if ($appointmentDate < date('Y-m-d')) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'No se pueden modificar citas en fechas pasadas'
                ]);
        }
        
        // Obtener información del servicio
        $service = $this->serviceModel->find($serviceId);
        
        if (!$service) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Servicio no encontrado'
                ]);
        }
        
        // Calcular hora de fin
        $endTime = $this->appointmentModel->calculateEndTime($startTime, $service['duration']);
        
        // Verificar si hay solapamiento (excluyendo la cita actual)
        if ($this->appointmentModel->hasOverlap($appointmentDate, $startTime, $endTime, $id)) {
            return $this->response
                ->setStatusCode(409)
                ->setJSON([
                    'success' => false,
                    'message' => 'El horario seleccionado no está disponible. Ya existe una cita en ese período.'
                ]);
        }
        
        // Preparar datos para actualizar
        $data = [
            'service_id' => $serviceId,
            'appointment_date' => $appointmentDate,
            'start_time' => $startTime . ':00',
            'end_time' => $endTime,
            'notes' => $notes
        ];
        
        if (!$this->appointmentModel->update($id, $data)) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al actualizar la cita',
                    'errors' => $this->appointmentModel->errors()
                ]);
        }
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'message' => 'Cita actualizada exitosamente',
                'data' => array_merge(['id' => $id], $data)
            ]);
    }

    /**
     * Cancel appointment
     */
    public function cancel($id)
    {
        $user = $this->request->user ?? null;
        
        if (!$user) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Usuario no autenticado'
                ]);
        }
        
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Cita no encontrada'
                ]);
        }
        
        // Verificar permisos: solo el dueño o admin puede cancelar
        if ($user['role'] !== 'admin' && $appointment['user_id'] != $user['id']) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => 'No tiene permisos para cancelar esta cita'
                ]);
        }
        
        // No permitir cancelar citas ya canceladas o completadas
        if (in_array($appointment['status'], ['cancelled', 'completed'])) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'No se puede cancelar una cita ' . $appointment['status']
                ]);
        }
        
        // Actualizar estado a cancelled
        if (!$this->appointmentModel->update($id, ['status' => 'cancelled'])) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al cancelar la cita'
                ]);
        }
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'message' => 'Cita cancelada exitosamente'
            ]);
    }

    /**
     * Delete appointment (admin only)
     */
    public function delete($id)
    {
        $user = $this->request->user ?? null;
        
        if (!$user || $user['role'] !== 'admin') {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => 'Acceso denegado: solo administradores pueden eliminar citas'
                ]);
        }
        
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Cita no encontrada'
                ]);
        }
        
        if (!$this->appointmentModel->delete($id)) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al eliminar la cita'
                ]);
        }
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'message' => 'Cita eliminada exitosamente'
            ]);
    }
}
