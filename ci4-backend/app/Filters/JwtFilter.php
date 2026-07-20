<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtFilter implements FilterInterface
{
    /**
     * Do whatever processing this filter needs to do.
     * By default it should not return anything during
     * normal execution. However, when an abnormal state
     * is found, it should return an instance of
     * CodeIgniter\HTTP\Response. If it does, script
     * execution will end and that Response will be
     * sent back to the client, allowing for error pages,
     * redirects, etc.
     *
     * @param RequestInterface $request
     * @param array|null       $arguments
     *
     * @return mixed
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // Obtener el token del header Authorization
        $authHeader = $request->getHeader('Authorization');
        
        if (!$authHeader) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Token de autorización no proporcionado'
                ]);
        }
        
        $token = null;
        
        // Extraer el token del formato "Bearer <token>"
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader->getValue(), $matches)) {
            $token = trim($matches[1]);
        } else {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Formato de token inválido. Use: Bearer <token>'
                ]);
        }
        
        if (empty($token)) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Token vacío'
                ]);
        }
        
        try {
            // Obtener la clave secreta desde la configuración
            $secretKey = env('jwt.secret', 'your-super-secret-jwt-key-change-this-in-production-2024');
            
            // Decodificar el token
            $decoded = JWT::decode($token, new Key($secretKey, 'HS256'));
            
            // Agregar la información del usuario decodificada al request
            $request->user = [
                'id' => $decoded->sub,
                'email' => $decoded->email ?? null,
                'role' => $decoded->role ?? null,
                'name' => $decoded->name ?? null
            ];
            
        } catch (\Firebase\JWT\SignatureInvalidException $e) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Token inválido: firma incorrecta'
                ]);
        } catch (\Firebase\JWT\BeforeValidException $e) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Token aún no válido'
                ]);
        } catch (\Firebase\JWT\ExpiredException $e) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Token expirado'
                ]);
        } catch (\Exception $e) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al procesar el token: ' . $e->getMessage()
                ]);
        }
        
        return null;
    }

    /**
     * Allows After filters to inspect and modify the response
     * object as needed. This method does not allow any way
     * to stop execution of other after filters, short of
     * throwing an Exception or Error.
     *
     * @param RequestInterface  $request
     * @param ResponseInterface $response
     * @param array|null        $arguments
     *
     * @return mixed
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
