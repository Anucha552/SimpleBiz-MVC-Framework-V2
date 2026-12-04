<?php
/**
 * AuthController
 *
 * จุดประสงค์: จัดการการเข้าสู่ระบบ การลงทะเบียน และการลืมรหัสผ่านของผู้ใช้
 */

namespace App\Controllers\Web;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Auth;
use App\Models\Users;

class AuthController extends Controller
{
    protected Users $users;    

    /**
     * รับ Request จาก Router เพื่อให้ Dependency Injection Container ได้
     */
    public function __construct(Users $users)
    {
        // กำหนด Dependencies ที่ต้องการที่นี่ (ถ้ามี) เช่น Model, Helper ฯลฯ

        $this->users = $users;
    }
    
    /**
     * รับ Request จาก Router เพื่อให้ Controller สามารถใช้งานข้อมูลจาก Request ได้
     */
    protected Request $request;

    /**
     * เมธอดสำหรับรับ Request จาก Router
     */
    public function setRequest(Request $request)
    {
        $this->request = $request;
    }
    /**
     * หน้าแรก
     */
    public function index(): Response
    {
        $resule = '';
        // $user = Auth::user() === null ? 'No data' : Auth::user();
        // $resule = print_r($user, true);

        // if (Auth::hasRole("manager")) {
        //     $resule = "ผู้ใช้มีสิทธิ์";
        // } else {
        //     $resule = "ผู้ใช้ไม่มีสิทธิ์";
        // }

        $resule = json_encode(
            Users::query()
            ->get()
        );

        return Response::html('<h1>Welcome, ' . ($resule) . '</h1><a href="/login">Login</a>');
    }

    /**
     * แสดงหน้า login
     */
    public function showLoginForm(): Response
    {
        return $this->responseView('auth/login', [], 'layouts/mainLogin');
    }

    /**
     * ดำเนินการ login
     */
    public function login(): Response
    {
        $credentials = $this->request->only(['username', 'password']);
        
        // ตรวจสอบรหหัสผ่านผู้ใช้ หากผู้ใช้เข้าสู่ระบบแล้วให้เปลี่ยนเส้นทางไปยัง dashboard
        if (Auth::attempt($credentials, true)) {
            return $this->redirect('/dashboard');
        } else {
            // หากการเข้าสู่ระบบล้มเหลว ให้เปลี่ยนเส้นทางกลับไปยังหน้า login พร้อมกับข้อความแจ้งเตือน
            $this->flash('error', 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
            return $this->back();
        }
    }

    /**
     * ดำเนินการ logout
     */
    public function logout(): Response
    {
        Auth::logout();
        return $this->redirect('/login');
    }

    /**
     * แสดงหน้า register
     */
    public function showRegisterForm(): Response
    {
        return $this->responseView('auth/register', [], 'layouts/mainLogin');
    }

    /**
     * แสดงหน้า forgot password
     */
    public function showForgotPasswordForm(): Response
    {
        return $this->responseView('auth/forgotpassword', [], 'layouts/mainLogin');
    }
}
