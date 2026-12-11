<?php
// app/Controllers/SectorController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Sector;
use App\Core\Session;
use App\Services\AuditService;

class SectorController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);
        $sectors = Sector::all();

        $this->render('masters/sectors', [
            'title' => 'Sectors Master Registry - CTP Faisalabad',
            'sectors' => $sectors,
        ]);
    }

    public function store(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE']);
        $this->validateCsrf();

        $code = trim((string)$this->request->post('code'));
        $name = trim((string)$this->request->post('name'));
        $desc = trim((string)$this->request->post('description'));

        if (empty($code) || empty($name)) {
            Session::flash('error', 'Sector Code and Sector Name are required.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/sectors');
        }

        try {
            $id = Sector::create([
                'code' => $code,
                'name' => $name,
                'description' => $desc,
                'status' => 'active',
            ]);

            AuditService::log('CREATE_SECTOR', 'Sector', (string)$id, ['name' => $name, 'code' => $code]);
            Session::flash('success', "Sector '{$name}' ({$code}) created successfully.");
        } catch (\Exception $e) {
            Session::flash('error', 'Error creating sector: ' . $e->getMessage());
        }

        $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/sectors');
    }
}
