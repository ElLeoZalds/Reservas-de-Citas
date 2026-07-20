<?php

namespace App\Models;

use CodeIgniter\Model;

class AppointmentModel extends Model
{
    protected $table            = 'appointments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'service_id',
        'appointment_date',
        'start_time',
        'end_time',
        'status',
        'notes'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules = [
        'user_id'         => 'required|integer|greater_than[0]',
        'service_id'      => 'required|integer|greater_than[0]',
        'appointment_date'=> 'required|valid_date',
        'start_time'      => 'required|valid_time',
        'end_time'        => 'required|valid_time',
        'status'          => 'permit_empty|in_list[pending,confirmed,cancelled,completed]',
        'notes'           => 'permit_empty|max_length[500]'
    ];

    protected $validationMessages = [
        'user_id' => [
            'required' => 'El usuario es requerido',
            'integer' => 'ID de usuario inválido'
        ],
        'service_id' => [
            'required' => 'El servicio es requerido',
            'integer' => 'ID de servicio inválido'
        ],
        'appointment_date' => [
            'required' => 'La fecha es requerida',
            'valid_date' => 'Fecha inválida'
        ],
        'start_time' => [
            'required' => 'La hora de inicio es requerida',
            'valid_time' => 'Hora de inicio inválida'
        ],
        'end_time' => [
            'required' => 'La hora de fin es requerida',
            'valid_time' => 'Hora de fin inválida'
        ]
    ];

    /**
     * Get appointments with user and service info
     */
    public function getAppointmentsWithDetails(?int $userId = null, ?string $status = null)
    {
        $builder = $this->db->table($this->table)
            ->select('appointments.*, users.name as user_name, users.email as user_email, 
                     services.name as service_name, services.duration, services.price')
            ->join('users', 'users.id = appointments.user_id')
            ->join('services', 'services.id = appointments.service_id');
        
        if ($userId !== null) {
            $builder->where('appointments.user_id', $userId);
        }
        
        if ($status !== null) {
            $builder->where('appointments.status', $status);
        }
        
        $builder->orderBy('appointments.appointment_date', 'DESC')
                ->orderBy('appointments.start_time', 'DESC');
        
        return $builder->get()->getResultArray();
    }

    /**
     * Check for overlapping appointments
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
     * Calculate end time based on start time and duration
     */
    public function calculateEndTime(string $startTime, int $durationMinutes): string
    {
        $parts = explode(':', $startTime);
        $startMinutes = intval($parts[0]) * 60 + intval($parts[1]);
        $endMinutes = $startMinutes + $durationMinutes;
        
        $hours = floor($endMinutes / 60);
        $mins = $endMinutes % 60;
        
        return sprintf('%02d:%02d:00', $hours, $mins);
    }

    /**
     * Get appointment statistics for dashboard
     */
    public function getStatistics(): array
    {
        $db = \Config\Database::connect();
        
        // Total citas
        $total = $db->table($this->table)->countAllResults();
        
        // Citas por estado
        $byStatus = $db->table($this->table)
            ->select('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->getResultArray();
        
        // Citas por semana (últimas 4 semanas)
        $byWeek = $db->table($this->table)
            ->select("DATE_FORMAT(appointment_date, '%Y-%u') as week, COUNT(*) as count")
            ->where('appointment_date >=', date('Y-m-d', strtotime('-4 weeks')))
            ->groupBy('week')
            ->orderBy('week', 'ASC')
            ->get()
            ->getResultArray();
        
        // Servicios más solicitados
        $topServices = $db->table($this->table)
            ->select('services.name, COUNT(*) as count')
            ->join('services', 'services.id = appointments.service_id')
            ->groupBy('appointments.service_id')
            ->orderBy('count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();
        
        return [
            'total' => $total,
            'by_status' => $byStatus,
            'by_week' => $byWeek,
            'top_services' => $topServices
        ];
    }
}
