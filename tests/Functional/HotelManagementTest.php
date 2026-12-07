<?php declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class HotelManagementTest extends WebTestCase
{
    public function testHotelManagementWorkflow(): void
    {
        $client = static::createClient();

        $connection = static::getContainer()
            ->get('doctrine')
            ->getConnection();

        // Nos aseguramos de no modificar la base de datos de desarrollo.
        self::assertSame(
            'app_test',
            $connection->fetchOne('SELECT current_database()')
        );

        // Creamos un administrador exclusivo para esta prueba.
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $hasher = static::getContainer()
            ->get(UserPasswordHasherInterface::class);

        $email = 'test-' . bin2hex(random_bytes(5)) . '@example.com';
        $password = bin2hex(random_bytes(16));

        $user = new User();
        $user
            ->setFullName('Administrador de pruebas')
            ->setEmail($email)
            ->setRoles(['ROLE_ADMIN'])
            ->setIsActive(true);

        $user->setPassword(
            $hasher->hashPassword($user, $password)
        );

        $em->persist($user);
        $em->flush();

        // Iniciamos sesión antes de realizar las operaciones del hotel.
        $client->jsonRequest('POST', '/api/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);

        self::assertResponseStatusCodeSame(200);

        $token = $this->response($client)['token'];

        $client->setServerParameter(
            'HTTP_AUTHORIZATION',
            'Bearer ' . $token
        );

        // Recuperamos la conexión después del inicio de sesión.
        $connection = static::getContainer()
            ->get('doctrine')
            ->getConnection();

        $cityId = (int) $connection->fetchOne(
            "SELECT id FROM cities WHERE name = 'Cartagena'"
        );

        $options = $connection->fetchFirstColumn(
            'SELECT id FROM room_options ORDER BY id'
        );

        self::assertGreaterThan(0, $cityId);
        self::assertCount(7, $options);

        $hotelData = [
            'name' => 'Test Hotel ' . bin2hex(random_bytes(5)),
            'address' => 'Calle 23 58-25',
            'taxId' => '12345678-9',
            'roomCapacity' => 42,
            'cityId' => $cityId,
        ];

        // No se debe permitir un hotel con capacidad negativa.
        $this->send($client, 'POST', '/api/hotels', [
            ...$hotelData,
            'roomCapacity' => -1,
        ]);

        self::assertResponseStatusCodeSame(422);

        // Registramos un hotel con datos válidos.
        $this->send(
            $client,
            'POST',
            '/api/hotels',
            $hotelData
        );

        self::assertResponseStatusCodeSame(201);

        $hotel = $this->response($client);
        $hotelId = (int) $hotel['id'];

        // Intentamos registrar el mismo hotel nuevamente.
        $this->send(
            $client,
            'POST',
            '/api/hotels',
            $hotelData
        );

        self::assertResponseStatusCodeSame(409);

        // Configuramos las primeras 25 habitaciones del hotel.
        $configData = [
            'hotelId' => $hotelId,
            'roomOptionId' => (int) $options[0],
            'quantity' => 25,
        ];

        $this->send(
            $client,
            'POST',
            '/api/hotel-room-configs',
            $configData
        );

        self::assertResponseStatusCodeSame(201);

        $configId = (int) $this->response($client)['id'];

        // Un hotel no puede tener dos configuraciones con la misma combinación.
        $this->send(
            $client,
            'POST',
            '/api/hotel-room-configs',
            $configData
        );

        self::assertResponseStatusCodeSame(409);

        // Solo quedan 17 habitaciones por configurar, por lo que 18 excederían la capacidad.
        $this->send(
            $client,
            'POST',
            '/api/hotel-room-configs',
            [
                ...$configData,
                'roomOptionId' => (int) $options[1],
                'quantity' => 18,
            ]
        );

        self::assertResponseStatusCodeSame(422);

        // Consultamos el resumen para comprobar las cantidades.
        $client->request(
            'GET',
            "/api/hotels/$hotelId/capacity"
        );

        self::assertResponseIsSuccessful();

        $summary = $this->response($client);

        self::assertSame(42, $summary['roomCapacity']);
        self::assertSame(25, $summary['configuredRooms']);
        self::assertSame(17, $summary['remainingRooms']);

        // La capacidad del hotel no puede ser menor a las habitaciones configuradas.
        $this->send(
            $client,
            'PUT',
            "/api/hotels/$hotelId",
            [
                ...$hotelData,
                'roomCapacity' => 20,
            ]
        );

        self::assertResponseStatusCodeSame(422);

        // Tampoco podemos superar la capacidad al editar una configuración.
        $this->send(
            $client,
            'PUT',
            "/api/hotel-room-configs/$configId",
            ['quantity' => 43]
        );

        self::assertResponseStatusCodeSame(422);

        // Actualizamos la cantidad de habitaciones dentro del límite permitido.
        $this->send(
            $client,
            'PUT',
            "/api/hotel-room-configs/$configId",
            ['quantity' => 30]
        );

        self::assertResponseStatusCodeSame(200);

        // No permitimos eliminar un hotel que todavía tiene habitaciones configuradas.
        $client->request(
            'DELETE',
            "/api/hotels/$hotelId"
        );

        self::assertResponseStatusCodeSame(409);

        // Eliminamos primero la configuración de habitaciones.
        $client->request(
            'DELETE',
            "/api/hotel-room-configs/$configId"
        );

        self::assertResponseStatusCodeSame(204);

        // Ahora podemos eliminar el hotel.
        $client->request(
            'DELETE',
            "/api/hotels/$hotelId"
        );

        self::assertResponseStatusCodeSame(204);

        // Verificamos que el hotel ya no exista.
        $client->request(
            'GET',
            "/api/hotels/$hotelId"
        );

        self::assertResponseStatusCodeSame(404);
    }

    private function send(
        KernelBrowser $client,
        string $method,
        string $url,
        array $data
    ): void {
        $client->request(
            $method,
            $url,
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/ld+json',
                'HTTP_ACCEPT' => 'application/ld+json',
            ],
            json_encode($data, JSON_THROW_ON_ERROR)
        );
    }

    private function response(KernelBrowser $client): array
    {
        return json_decode(
            $client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }
}
