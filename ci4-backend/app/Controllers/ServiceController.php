<?php

namespace App\Controllers;

use App\Models\ServiceModel;

class ServiceController extends BaseController
{
    protected $serviceModel;
    
    public function __construct()
    {
        $this->serviceModel = new ServiceModel();
    }

    /**
     * Get all services
     */
    public function index()
    {
        $services = $this->serviceModel->findAll();
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'data' => $services
            ]);
    }

    /**
     * Get single service
     */
    public function show($id)
    {
        $service = $this->serviceModel->find($id);
        
        if (!$service) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Servicio no encontrado'
                ]);
        }
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'data' => $service
            ]);
    }

    /**
     * Create new service (admin only)
     */
    public function store()
    {
        // Validar datos de entrada
        $rules = [
            'name' => [
                'label'  => 'Nombre',
                'rules'  => 'required|min_length[3]|max_length[100]',
                'errors' => [
                    'required' => 'El nombre del servicio es requerido',
                    'min_length' => 'El nombre debe tener al menos 3 caracteres'
                ]
            ],
            'description' => [
                'label'  => 'Descripción',
                'rules'  => 'permit_empty|max_length[500]',
                'errors' => [
                    'max_length' => 'La descripción no puede exceder 500 caracteres'
                ]
            ],
            'duration' => [
                'label'  => 'Duración',
                'rules'  => 'required|integer|greater_than[0]',
                'errors' => [
                    'required' => 'La duración es requerida',
                    'integer' => 'La duración debe ser un número entero',
                    'greater_than' => 'La duración debe ser mayor a 0'
                ]
            ],
            'price' => [
                'label'  => 'Precio',
                'rules'  => 'required|decimal',
                'errors' => [
                    'required' => 'El precio es requerido',
                    'decimal' => 'El precio debe ser un número decimal válido'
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

        $data = [
            'name' => $this->request->getPost('name'),
            'description' => $this->request->getPost('description') ?? null,
            'duration' => (int)$this->request->getPost('duration'),
            'price' => (float)$this->request->getPost('price'),
            'status' => 1
        ];

        if (!$this->serviceModel->insert($data)) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al crear el servicio',
                    'errors' => $this->serviceModel->errors()
                ]);
        }

        $serviceId = $this->serviceModel->getInsertID();
        $data['id'] = $serviceId;

        return $this->response
            ->setStatusCode(201)
            ->setJSON([
                'success' => true,
                'message' => 'Servicio creado exitosamente',
                'data' => $data
            ]);
    }

    /**
     * Update service (admin only)
     */
    public function update($id)
    {
        $service = $this->serviceModel->find($id);
        
        if (!$service) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Servicio no encontrado'
                ]);
        }

        // Validar datos de entrada
        $rules = [
            'name' => [
                'label'  => 'Nombre',
                'rules'  => 'required|min_length[3]|max_length[100]',
                'errors' => [
                    'required' => 'El nombre del servicio es requerido',
                    'min_length' => 'El nombre debe tener al menos 3 caracteres'
                ]
            ],
            'description' => [
                'label'  => 'Descripción',
                'rules'  => 'permit_empty|max_length[500]',
                'errors' => [
                    'max_length' => 'La descripción no puede exceder 500 caracteres'
                ]
            ],
            'duration' => [
                'label'  => 'Duración',
                'rules'  => 'required|integer|greater_than[0]',
                'errors' => [
                    'required' => 'La duración es requerida',
                    'integer' => 'La duración debe ser un número entero',
                    'greater_than' => 'La duración debe ser mayor a 0'
                ]
            ],
            'price' => [
                'label'  => 'Precio',
                'rules'  => 'required|decimal',
                'errors' => [
                    'required' => 'El precio es requerido',
                    'decimal' => 'El precio debe ser un número decimal válido'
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

        $data = [
            'name' => $this->request->getPost('name'),
            'description' => $this->request->getPost('description') ?? null,
            'duration' => (int)$this->request->getPost('duration'),
            'price' => (float)$this->request->getPost('price')
        ];

        if (!$this->serviceModel->update($id, $data)) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al actualizar el servicio',
                    'errors' => $this->serviceModel->errors()
                ]);
        }

        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'message' => 'Servicio actualizado exitosamente',
                'data' => array_merge(['id' => $id], $data)
            ]);
    }

    /**
     * Delete service (admin only)
     */
    public function delete($id)
    {
        $service = $this->serviceModel->find($id);
        
        if (!$service) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Servicio no encontrado'
                ]);
        }

        // Verificar si tiene citas asociadas (opcional - podríamos hacer soft delete)
        $db = \Config\Database::connect();
        $appointmentsCount = $db->table('appointments')
            ->where('service_id', $id)
            ->countAllResults();
        
        if ($appointmentsCount > 0) {
            // En lugar de borrar, desactivamos el servicio
            $this->serviceModel->update($id, ['status' => 0]);
            
            return $this->response
                ->setStatusCode(200)
                ->setJSON([
                    'success' => true,
                    'message' => 'Servicio desactivado (tiene citas asociadas)',
                    'data' => ['id' => $id, 'status' => 0]
                ]);
        }

        if (!$this->serviceModel->delete($id)) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al eliminar el servicio'
                ]);
        }

        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'message' => 'Servicio eliminado exitosamente'
            ]);
    }

    /**
     * Get available time slots for a service on a specific date
     */
    public function getAvailableSlots()
    {
        $date = $this->request->getGet('date');
        $serviceId = $this->request->getGet('service_id');
        
        if (!$date || !$serviceId) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'Los parámetros date y service_id son requeridos'
                ]);
        }
        
        // Validar formato de fecha
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'Formato de fecha inválido. Use YYYY-MM-DD'
                ]);
        }
        
        // No permitir fechas en el pasado
        if ($date < date('Y-m-d')) {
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
        
        // Obtener slots disponibles
        $availableSlots = $this->serviceModel->getAvailableSlots(
            $date,
            $serviceId,
            $service['duration']
        );
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'data' => [
                    'date' => $date,
                    'service_id' => $serviceId,
                    'service_name' => $service['name'],
                    'duration' => $service['duration'],
                    'available_slots' => $availableSlots
                ]
            ]);
    }
}
