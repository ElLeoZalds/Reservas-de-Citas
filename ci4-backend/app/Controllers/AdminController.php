<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\ServiceModel;
use App\Models\AppointmentModel;

class AdminController extends BaseController
{
    protected $userModel;
    protected $serviceModel;
    protected $appointmentModel;
    
    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->serviceModel = new ServiceModel();
        $this->appointmentModel = new AppointmentModel();
    }

    /**
     * Get dashboard statistics
     */
    public function dashboard()
    {
        $db = \Config\Database::connect();
        
        // Número de usuarios
        $totalUsers = $db->table('users')->countAllResults();
        
        // Número de servicios activos
        $totalServices = $db->table('services')
            ->where('status', 1)
            ->countAllResults();
        
        // Número de citas totales
        $totalAppointments = $db->table('appointments')->countAllResults();
        
        // Citas por estado
        $appointmentsByStatus = $db->table('appointments')
            ->select('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->getResultArray();
        
        // Convertir a formato más usable
        $statusCounts = [];
        foreach ($appointmentsByStatus as $item) {
            $statusCounts[$item['status']] = (int)$item['count'];
        }
        
        // Citas por semana (últimas 4 semanas)
        $appointmentsByWeek = $db->table('appointments')
            ->select("DATE_FORMAT(appointment_date, '%Y-%u') as week, COUNT(*) as count")
            ->where('appointment_date >=', date('Y-m-d', strtotime('-4 weeks')))
            ->groupBy('week')
            ->orderBy('week', 'ASC')
            ->get()
            ->getResultArray();
        
        // Formatear datos para el gráfico
        $weeklyLabels = [];
        $weeklyData = [];
        foreach ($appointmentsByWeek as $item) {
            $weeklyLabels[] = 'Semana ' . substr($item['week'], -2);
            $weeklyData[] = (int)$item['count'];
        }
        
        // Últimas reservas (últimas 10)
        $recentAppointments = $db->table('appointments')
            ->select('appointments.*, users.name as user_name, services.name as service_name')
            ->join('users', 'users.id = appointments.user_id')
            ->join('services', 'services.id = appointments.service_id')
            ->orderBy('appointments.created_at', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();
        
        // Servicios más solicitados
        $topServices = $db->table('appointments')
            ->select('services.name, services.id, COUNT(*) as count')
            ->join('services', 'services.id = appointments.service_id')
            ->groupBy('appointments.service_id')
            ->orderBy('count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();
        
        // Ingresos del mes actual (citas completadas o confirmadas)
        $currentMonthRevenue = $db->table('appointments')
            ->select('SUM(services.price) as total')
            ->join('services', 'services.id = appointments.service_id')
            ->where('MONTH(appointments.appointment_date)', date('n'))
            ->where('YEAR(appointments.appointment_date)', date('Y'))
            ->whereIn('appointments.status', ['confirmed', 'completed'])
            ->get()
            ->getRowArray();
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'data' => [
                    'summary' => [
                        'total_users' => $totalUsers,
                        'total_services' => $totalServices,
                        'total_appointments' => $totalAppointments,
                        'appointments_by_status' => $statusCounts,
                        'monthly_revenue' => (float)($currentMonthRevenue['total'] ?? 0)
                    ],
                    'charts' => [
                        'weekly_appointments' => [
                            'labels' => $weeklyLabels,
                            'data' => $weeklyData
                        ],
                        'top_services' => $topServices
                    ],
                    'recent_appointments' => $recentAppointments
                ]
            ]);
    }

    /**
     * Get all users (admin only)
     */
    public function users()
    {
        $users = $this->userModel
            ->select('id, name, email, role, status, created_at')
            ->findAll();
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'data' => $users
            ]);
    }

    /**
     * Get all appointments with details (admin only)
     */
    public function appointments()
    {
        $appointments = $this->appointmentModel->getAppointmentsWithDetails();
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'data' => $appointments
            ]);
    }
}
