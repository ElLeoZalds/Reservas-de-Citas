<?php

namespace App\Models;

use CodeIgniter\Model;

class ServiceModel extends Model
{
    protected $table            = 'services';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'description',
        'duration',
        'price',
        'status'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules = [
        'name'        => 'required|min_length[3]|max_length[100]',
        'description' => 'permit_empty|max_length[500]',
        'duration'    => 'required|integer|greater_than[0]',
        'price'       => 'required|decimal',
        'status'      => 'permit_empty|in_list[0,1]'
    ];

    protected $validationMessages = [
        'name' => [
            'required' => 'El nombre del servicio es requerido',
            'min_length' => 'El nombre debe tener al menos 3 caracteres'
        ],
        'duration' => [
            'required' => 'La duración es requerida',
            'integer' => 'La duración debe ser un número entero',
            'greater_than' => 'La duración debe ser mayor a 0'
        ],
        'price' => [
            'required' => 'El precio es requerido',
            'decimal' => 'El precio debe ser un número decimal válido'
        ]
    ];

    /**
     * Get all active services
     */
    public function getActiveServices()
    {
        return $this->where('status', 1)->findAll();
    }

    /**
     * Check for overlapping appointments
     * 
     * @param string $date Appointment date (Y-m-d)
     * @param string $startTime Start time (H:i:s)
     * @param string $endTime End time (H:i:s)
     * @param int|null $excludeId Appointment ID to exclude (for updates)
     * @return bool True if there's an overlap
     */
    public function hasOverlap(string $date, string $startTime, string $endTime, ?int $excludeId = null): bool
    {
        $db = \Config\Database::connect();
        
        $sql = "SELECT COUNT(*) as count FROM appointments 
                WHERE appointment_date = ? 
                AND status != 'cancelled'
                AND (start_time < ? AND end_time > ?)";
        
        $params = [$date, $endTime, $startTime];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $query = $db->query($sql, $params);
        $result = $query->getRow();
        
        return $result->count > 0;
    }

    /**
     * Get available time slots for a given date and service
     * 
     * @param string $date Date in Y-m-d format
     * @param int $serviceId Service ID
     * @param int $duration Duration in minutes
     * @return array Array of available time slots
     */
    public function getAvailableSlots(string $date, int $serviceId, int $duration): array
    {
        $db = \Config\Database::connect();
        
        // Horario laboral: 09:00 a 18:00
        $workStart = 9 * 60; // 540 minutos desde medianoche
        $workEnd = 18 * 60;  // 1080 minutos desde medianoche
        
        // Obtener todas las citas del día que no estén canceladas
        $appointments = $db->table('appointments')
            ->select('start_time, end_time')
            ->where('appointment_date', $date)
            ->where('status !=', 'cancelled')
            ->get()
            ->getResultArray();
        
        // Convertir a minutos
        $bookedSlots = [];
        foreach ($appointments as $appointment) {
            $startMinutes = $this->timeToMinutes($appointment['start_time']);
            $endMinutes = $this->timeToMinutes($appointment['end_time']);
            
            for ($i = $startMinutes; $i < $endMinutes; $i++) {
                $bookedSlots[$i] = true;
            }
        }
        
        // Generar slots disponibles cada 15 minutos
        $availableSlots = [];
        $slotDuration = 15; // minutos
        
        for ($time = $workStart; $time + $duration <= $workEnd; $time += $slotDuration) {
            $isAvailable = true;
            
            // Verificar si algún minuto del slot está ocupado
            for ($i = $time; $i < $time + $duration; $i++) {
                if (isset($bookedSlots[$i])) {
                    $isAvailable = false;
                    break;
                }
            }
            
            if ($isAvailable) {
                $availableSlots[] = $this->minutesToTime($time);
            }
        }
        
        return $availableSlots;
    }

    /**
     * Convert time string to minutes since midnight
     */
    private function timeToMinutes(string $time): int
    {
        $parts = explode(':', $time);
        return intval($parts[0]) * 60 + intval($parts[1]);
    }

    /**
     * Convert minutes since midnight to time string
     */
    private function minutesToTime(int $minutes): string
    {
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        return sprintf('%02d:%02d', $hours, $mins);
    }
}
