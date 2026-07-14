<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Catalogo;
use App\Models\Colaborador;
use App\Models\PerfilLaboral;
use App\Services\DataSanitizer;
use App\Services\IntegritySigner;
use App\Services\Validator;
use PDO;
use Throwable;

final class ColaboradorController extends Controller
{
    public function index(): void
    {
        $this->render('colaboradores/index', [
            'title' => 'Colaboradores',
            'colaboradores' => Colaborador::all(),
        ]);
    }

    public function create(): void
    {
        $this->renderCreate([
            'fecha_inicio' => date('Y-m-d'),
            'sexo' => '',
        ]);
    }

    public function store(): void
    {
        \verify_csrf();

        $collaborator = DataSanitizer::collaborator($_POST);
        $profile = DataSanitizer::profile($_POST);
        $errors = array_merge(
            Validator::collaborator($collaborator),
            Validator::profile($profile)
        );

        if (Colaborador::identityExists((string) $collaborator['identidad'])) {
            $errors['identidad'] = 'Ya existe un colaborador con esa identidad.';
        }
        if (Colaborador::emailExists((string) $collaborator['email'])) {
            $errors['email'] = 'Ya existe un colaborador con ese correo.';
        }

        $old = array_merge($collaborator, $profile);
        if ($errors !== []) {
            $this->renderCreate($old, $errors, 422);
            return;
        }

        Database::transaction(function (PDO $pdo) use ($collaborator, $profile): void {
            unset($pdo); // La transacción se comparte mediante la conexión singleton.
            $employeeId = Colaborador::create($collaborator);
            $signaturePayload = array_merge($profile, ['codigo_empleado' => $employeeId]);

            PerfilLaboral::create(array_merge($profile, [
                'colaborador_id' => $employeeId,
                'firma_integridad' => IntegritySigner::sign($signaturePayload),
                'algoritmo_firma' => IntegritySigner::algorithm(),
            ]));
        });

        \flash('success', 'Colaborador y perfil laboral guardados correctamente.');
        \redirect('');
    }

    public function edit(string $id): void
    {
        $employeeId = (int) $id;
        $collaborator = Colaborador::find($employeeId);
        if ($collaborator === null) {
            $this->notFound('No se encontró el colaborador solicitado.');
            return;
        }

        $this->render('colaboradores/edit', [
            'title' => 'Editar colaborador',
            'collaborator' => $collaborator,
            'old' => $collaborator,
            'errors' => [],
            'catalogs' => Catalogo::formOptions(),
        ]);
    }

    public function update(string $id): void
    {
        \verify_csrf();
        $employeeId = (int) $id;
        $existing = Colaborador::find($employeeId);
        if ($existing === null) {
            $this->notFound('No se encontró el colaborador solicitado.');
            return;
        }

        $collaborator = DataSanitizer::collaborator($_POST);
        $errors = Validator::collaborator($collaborator);

        if (Colaborador::identityExists((string) $collaborator['identidad'], $employeeId)) {
            $errors['identidad'] = 'Ya existe otro colaborador con esa identidad.';
        }
        if (Colaborador::emailExists((string) $collaborator['email'], $employeeId)) {
            $errors['email'] = 'Ya existe otro colaborador con ese correo.';
        }

        if ($errors !== []) {
            $this->render('colaboradores/edit', [
                'title' => 'Editar colaborador',
                'collaborator' => $existing,
                'old' => $collaborator,
                'errors' => $errors,
                'catalogs' => Catalogo::formOptions(),
            ], 422);
            return;
        }

        Colaborador::update($employeeId, $collaborator);
        \flash('success', 'Datos personales y de contacto actualizados.');
        \redirect('');
    }

    public function promotionForm(string $id): void
    {
        $employeeId = (int) $id;
        $collaborator = Colaborador::find($employeeId);
        if ($collaborator === null) {
            $this->notFound('No se encontró el colaborador solicitado.');
            return;
        }

        $this->render('colaboradores/promote', [
            'title' => 'Nuevo perfil laboral / promoción',
            'collaborator' => $collaborator,
            'currentProfile' => PerfilLaboral::currentForEmployee($employeeId),
            'old' => ['fecha_inicio' => date('Y-m-d')],
            'errors' => [],
            'catalogs' => Catalogo::formOptions(),
        ]);
    }

    public function promote(string $id): void
    {
        \verify_csrf();
        $employeeId = (int) $id;
        $collaborator = Colaborador::find($employeeId);
        if ($collaborator === null) {
            $this->notFound('No se encontró el colaborador solicitado.');
            return;
        }

        $profile = DataSanitizer::profile($_POST);
        $errors = Validator::profile($profile);
        $current = PerfilLaboral::currentForEmployee($employeeId);

        if ($current !== null && isset($profile['fecha_inicio']) && $profile['fecha_inicio'] < $current['fecha_inicio']) {
            $errors['fecha_inicio'] = 'La promoción no puede iniciar antes que el cargo actual.';
        }

        if ($errors !== []) {
            $this->render('colaboradores/promote', [
                'title' => 'Nuevo perfil laboral / promoción',
                'collaborator' => $collaborator,
                'currentProfile' => $current,
                'old' => $profile,
                'errors' => $errors,
                'catalogs' => Catalogo::formOptions(),
            ], 422);
            return;
        }

        try {
            Database::transaction(function (PDO $pdo) use ($employeeId, $profile): void {
                unset($pdo);
                PerfilLaboral::closeCurrentForPromotion($employeeId, (string) $profile['fecha_inicio']);
                $signaturePayload = array_merge($profile, ['codigo_empleado' => $employeeId]);

                PerfilLaboral::create(array_merge($profile, [
                    'colaborador_id' => $employeeId,
                    'firma_integridad' => IntegritySigner::sign($signaturePayload),
                    'algoritmo_firma' => IntegritySigner::algorithm(),
                ]));
                Colaborador::setActive($employeeId, true);
            });
        } catch (Throwable $exception) {
            $errors['general'] = $exception->getMessage();
            $this->render('colaboradores/promote', [
                'title' => 'Nuevo perfil laboral / promoción',
                'collaborator' => $collaborator,
                'currentProfile' => $current,
                'old' => $profile,
                'errors' => $errors,
                'catalogs' => Catalogo::formOptions(),
            ], 422);
            return;
        }

        \flash('success', 'Se creó el nuevo perfil y el cargo anterior quedó en el historial.');
        \redirect('reportes');
    }

    public function terminationForm(string $id): void
    {
        $employeeId = (int) $id;
        $collaborator = Colaborador::find($employeeId);
        if ($collaborator === null) {
            $this->notFound('No se encontró el colaborador solicitado.');
            return;
        }

        $current = PerfilLaboral::currentForEmployee($employeeId);
        if ($current === null) {
            \flash('error', 'El colaborador no tiene un cargo activo para finalizar.');
            \redirect('');
        }

        $this->render('colaboradores/terminate', [
            'title' => 'Registrar baja',
            'collaborator' => $collaborator,
            'currentProfile' => $current,
            'old' => ['fecha_fin' => date('Y-m-d'), 'motivo_baja' => ''],
            'errors' => [],
        ]);
    }

    public function terminate(string $id): void
    {
        \verify_csrf();
        $employeeId = (int) $id;
        $collaborator = Colaborador::find($employeeId);
        if ($collaborator === null) {
            $this->notFound('No se encontró el colaborador solicitado.');
            return;
        }

        $current = PerfilLaboral::currentForEmployee($employeeId);
        if ($current === null) {
            \flash('error', 'El colaborador no tiene un cargo activo para finalizar.');
            \redirect('');
        }

        $termination = DataSanitizer::termination($_POST);
        $errors = Validator::termination($termination, (string) $current['fecha_inicio']);

        if ($errors !== []) {
            $this->render('colaboradores/terminate', [
                'title' => 'Registrar baja',
                'collaborator' => $collaborator,
                'currentProfile' => $current,
                'old' => $termination,
                'errors' => $errors,
            ], 422);
            return;
        }

        Database::transaction(function (PDO $pdo) use ($employeeId, $termination): void {
            unset($pdo);
            PerfilLaboral::terminateCurrent(
                $employeeId,
                $termination['fecha_fin'],
                $termination['motivo_baja']
            );
            Colaborador::setActive($employeeId, false);
        });

        \flash('success', 'La baja fue registrada; Empleado_Activo y Cargo_Activo quedaron en 0.');
        \redirect('reportes');
    }

    /** @param array<string,mixed> $old @param array<string,string> $errors */
    private function renderCreate(array $old, array $errors = [], int $status = 200): void
    {
        $this->render('colaboradores/create', [
            'title' => 'Registrar colaborador',
            'old' => $old,
            'errors' => $errors,
            'catalogs' => Catalogo::formOptions(),
        ], $status);
    }
}
