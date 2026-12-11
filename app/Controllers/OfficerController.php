<?php
// app/Controllers/OfficerController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Officer;
use App\Models\Sector;
use App\Core\Session;
use App\Services\AuditService;

class OfficerController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);
        $officers = Officer::all();
        $sectors = Sector::all();

        $this->render('masters/officers', [
            'title' => 'Traffic Officers Master Registry - CTP Faisalabad',
            'officers' => $officers,
            'sectors' => $sectors,
        ]);
    }

    public function store(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE']);
        $this->validateCsrf();

        $beltNo = trim((string)$this->request->post('belt_no'));
        $name = trim((string)$this->request->post('name'));
        $rank = trim((string)$this->request->post('rank')) ?: 'Traffic Warden';
        $sectorId = $this->request->post('current_sector_id');

        if (empty($beltNo) || empty($name)) {
            Session::flash('error', 'Belt Number and Officer Name are required.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/officers');
        }

        try {
            $id = Officer::create([
                'belt_no' => $beltNo,
                'name' => $name,
                'rank' => $rank,
                'current_sector_id' => $sectorId,
                'status' => 'active',
            ]);

            AuditService::log('CREATE_OFFICER', 'Officer', (string)$id, ['name' => $name, 'belt_no' => $beltNo]);
            Session::flash('success', "Officer '{$name}' (Belt #{$beltNo}) registered successfully.");
        } catch (\Exception $e) {
            Session::flash('error', 'Error creating officer: ' . $e->getMessage());
        }

        $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/officers');
    }
}
