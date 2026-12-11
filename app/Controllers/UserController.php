<?php
// app/Controllers/UserController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Core\Auth;
use App\Core\Session;
use App\Services\AuditService;
use Exception;

class UserController extends Controller
{
    private function getAppUrl(): string
    {
        $config = require __DIR__ . '/../../config/app.php';
        return $config['app_url'] ?? '';
    }

    public function index(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);

        $users = User::all();
        $roles = User::allRoles();

        $this->render('masters/users/index', [
            'title' => 'User Account Management — CTP Faisalabad',
            'users' => $users,
            'roles' => $roles,
        ]);
    }

    public function store(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);
        $this->validateCsrf();

        $username = trim((string)$this->request->post('username'));
        $fullName = trim((string)$this->request->post('full_name'));
        $email    = trim((string)$this->request->post('email'));
        $roleId   = (int)$this->request->post('role_id');
        $status   = in_array($this->request->post('status'), ['ACTIVE', 'INACTIVE']) ? $this->request->post('status') : 'ACTIVE';
        $password = (string)$this->request->post('password');

        if (empty($username) || empty($fullName) || empty($email) || empty($password) || $roleId <= 0) {
            Session::flash('error', 'All fields (Username, Full Name, Email, Role, Password) are required.');
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        if (strlen($password) < 6) {
            Session::flash('error', 'Password must be at least 6 characters long.');
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        if (User::findByUsername($username)) {
            Session::flash('error', "Username '{$username}' is already taken.");
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        if (User::findByEmail($email)) {
            Session::flash('error', "Email address '{$email}' is already registered.");
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        try {
            $newId = User::create([
                'username'  => $username,
                'full_name' => $fullName,
                'email'     => $email,
                'role_id'   => $roleId,
                'status'    => $status,
                'password'  => $password,
            ]);

            AuditService::log('USER_CREATE', 'User', (string)$newId, [
                'username'  => $username,
                'full_name' => $fullName,
                'role_id'   => $roleId,
            ]);

            Session::flash('success', "User account '{$username}' created successfully.");
        } catch (Exception $e) {
            Session::flash('error', 'Failed to create user account: ' . $e->getMessage());
        }

        $this->redirect($this->getAppUrl() . '/masters/users');
    }

    public function update(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);
        $this->validateCsrf();

        $id       = (int)$this->request->post('user_id');
        $fullName = trim((string)$this->request->post('full_name'));
        $email    = trim((string)$this->request->post('email'));
        $roleId   = (int)$this->request->post('role_id');
        $status   = in_array($this->request->post('status'), ['ACTIVE', 'INACTIVE']) ? $this->request->post('status') : 'ACTIVE';

        $user = User::findById($id);
        if (!$user) {
            Session::flash('error', 'Target user account not found.');
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        if (empty($fullName) || empty($email) || $roleId <= 0) {
            Session::flash('error', 'Full Name, Email, and Role are required.');
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        // Check unique email for another user
        $existingEmail = User::findByEmail($email);
        if ($existingEmail && (int)$existingEmail['id'] !== $id) {
            Session::flash('error', "Email address '{$email}' is already in use by another account.");
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        try {
            User::update($id, [
                'full_name' => $fullName,
                'email'     => $email,
                'role_id'   => $roleId,
                'status'    => $status,
            ]);

            AuditService::log('USER_UPDATE', 'User', (string)$id, [
                'full_name' => $fullName,
                'email'     => $email,
                'role_id'   => $roleId,
                'status'    => $status,
            ]);

            Session::flash('success', "User account '{$user['username']}' updated successfully.");
        } catch (Exception $e) {
            Session::flash('error', 'Failed to update user account: ' . $e->getMessage());
        }

        $this->redirect($this->getAppUrl() . '/masters/users');
    }

    public function adminResetPassword(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);
        $this->validateCsrf();

        $id              = (int)$this->request->post('user_id');
        $newPassword     = (string)$this->request->post('new_password');
        $confirmPassword = (string)$this->request->post('confirm_password');

        $user = User::findById($id);
        if (!$user) {
            Session::flash('error', 'Target user account not found.');
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        if (empty($newPassword) || strlen($newPassword) < 6) {
            Session::flash('error', 'New password must be at least 6 characters long.');
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        if ($newPassword !== $confirmPassword) {
            Session::flash('error', 'New password and confirmation password do not match.');
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        try {
            User::updatePassword($id, $newPassword);

            AuditService::log('ADMIN_RESET_PASSWORD', 'User', (string)$id, [
                'target_username' => $user['username'],
            ]);

            Session::flash('success', "Password for account '{$user['username']}' reset successfully.");
        } catch (Exception $e) {
            Session::flash('error', 'Failed to reset password: ' . $e->getMessage());
        }

        $this->redirect($this->getAppUrl() . '/masters/users');
    }

    public function toggleStatus(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);
        $this->validateCsrf();

        $id = (int)$this->request->post('user_id');

        if ($id === Auth::id()) {
            Session::flash('error', 'You cannot deactivate your own logged-in account.');
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        $user = User::findById($id);
        if (!$user) {
            Session::flash('error', 'Target user account not found.');
            $this->redirect($this->getAppUrl() . '/masters/users');
        }

        try {
            User::toggleStatus($id);

            $updatedUser = User::findById($id);
            $newStatus = $updatedUser['status'] ?? 'UNKNOWN';

            AuditService::log('USER_STATUS_TOGGLE', 'User', (string)$id, [
                'username'   => $user['username'],
                'new_status' => $newStatus,
            ]);

            Session::flash('success', "Account status for '{$user['username']}' changed to {$newStatus}.");
        } catch (Exception $e) {
            Session::flash('error', 'Failed to toggle account status: ' . $e->getMessage());
        }

        $this->redirect($this->getAppUrl() . '/masters/users');
    }

    public function showChangePassword(): void
    {
        $this->requireAuth();

        $this->render('profile/change_password', [
            'title' => 'Change My Password — CTP Faisalabad',
            'user'  => Auth::user(),
        ]);
    }

    public function changePassword(): void
    {
        $this->requireAuth();
        $this->validateCsrf();

        $currentUserId   = Auth::id();
        $currentPassword = (string)$this->request->post('current_password');
        $newPassword     = (string)$this->request->post('new_password');
        $confirmPassword = (string)$this->request->post('confirm_password');

        $user = User::findById($currentUserId);
        if (!$user) {
            Session::flash('error', 'User account session invalid. Please log in again.');
            $this->redirect($this->getAppUrl() . '/login');
        }

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            Session::flash('error', 'All password fields are required.');
            $this->redirect($this->getAppUrl() . '/profile/change-password');
        }

        $currentValid = password_verify($currentPassword, $user['password']) || ($user['password'] === $currentPassword);
        if (!$currentValid) {
            Session::flash('error', 'Your current password is incorrect.');
            $this->redirect($this->getAppUrl() . '/profile/change-password');
        }

        if (strlen($newPassword) < 6) {
            Session::flash('error', 'New password must be at least 6 characters long.');
            $this->redirect($this->getAppUrl() . '/profile/change-password');
        }

        if ($newPassword !== $confirmPassword) {
            Session::flash('error', 'New password and confirmation password do not match.');
            $this->redirect($this->getAppUrl() . '/profile/change-password');
        }

        try {
            User::updatePassword($currentUserId, $newPassword);

            AuditService::log('USER_CHANGE_PASSWORD', 'User', (string)$currentUserId, [
                'username' => $user['username'],
            ]);

            Session::flash('success', 'Your password has been changed successfully.');
            $this->redirect($this->getAppUrl() . '/profile/change-password');
        } catch (Exception $e) {
            Session::flash('error', 'Failed to update password: ' . $e->getMessage());
            $this->redirect($this->getAppUrl() . '/profile/change-password');
        }
    }
}
