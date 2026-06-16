<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

class CRUDstaff extends Database
{
    public function findByUsername(string $username): ?array
    {
        $sql = " SELECT  id, fullname, username, password, role, staff_page FROM staffs WHERE username = :username LIMIT 1 ";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':username', trim($username), PDO::PARAM_STR);
        $stmt->execute();
        $staff = $stmt->fetch(PDO::FETCH_ASSOC);
        return $staff ?: null;
    }

    public function createStaff(
        string $fullname,
        string $username,
        string $password,
        string $c_password,
        string $role
    ): array {
        $fullname = trim($fullname);
        $username = trim($username);
        $role     = trim($role);
        if (
            $fullname === '' ||
            $username === '' ||
            $password === '' ||
            $c_password === '' ||
            $role === ''
        ) {
            return [
                'success' => false,
                'message' => 'กรุณากรอกข้อมูลให้ครบถ้วน'
            ];
        }
        if ($password !== $c_password) {
            return [
                'success' => false,
                'message' => 'Password และ Confirm Password ไม่ตรงกัน'
            ];
        }
        if (strlen($password) < 6) {
            return [
                'success' => false,
                'message' => 'Password ต้องมีอย่างน้อย 6 ตัวอักษร'
            ];
        }
        $allowedRoles = ['admin', 'officer', 'supervisor'];
        if (!in_array($role, $allowedRoles, true)) {
            return [
                'success' => false,
                'message' => 'Role ไม่ถูกต้อง'
            ];
        }

        if ($this->findByUsername($username)) {
            return [
                'success' => false,
                'message' => 'Username นี้ถูกใช้งานแล้ว'
            ];
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $sql = " INSERT INTO staffs (fullname, username, password, role ) VALUES ( :fullname, :username, :password, :role ) ";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':fullname', $fullname, PDO::PARAM_STR);
        $stmt->bindValue(':username', $username, PDO::PARAM_STR);
        $stmt->bindValue(':password', $hashedPassword, PDO::PARAM_STR);
        $stmt->bindValue(':role', $role, PDO::PARAM_STR);
        $stmt->execute();
        return [
            'success' => true,
            'message' => 'เพิ่มข้อมูล Staff สำเร็จ'
        ];
    }

    public function authenticate(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return [
                'success' => false,
                'message' => 'กรุณากรอก Username และ Password'
            ];
        }
        $staff = $this->findByUsername($username);
        if (!$staff) {
            return [
                'success' => false,
                'message' => 'Username หรือ Password ไม่ถูกต้อง'
            ];
        }

        if (!password_verify($password, $staff['password'])) {
            return [
                'success' => false,
                'message' => 'Username หรือ Password ไม่ถูกต้อง'
            ];
        }
        unset($staff['password']);
        return [
            'success' => true,
            'message' => 'เข้าสู่ระบบสำเร็จ',
            'staff' => $staff
        ];
    }
}