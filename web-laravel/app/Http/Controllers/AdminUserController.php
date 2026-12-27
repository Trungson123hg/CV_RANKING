<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $keyword = trim((string) $request->input('q', ''));
        $perPageInput = (int) $request->input('per_page', 5);
        $allowedPerPage = [3, 5, 10, 20];

        if (in_array($perPageInput, $allowedPerPage) == FALSE) {
            $perPage = 5;
        } else {
            $perPage = $perPageInput;
        }

        $query = User::orderBy('id', 'asc');

        if ($keyword != '') {
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->where('employee_code', 'like', '%' . $keyword . '%')
                    ->orWhere('name', 'like', '%' . $keyword . '%')
                    ->orWhere('email', 'like', '%' . $keyword . '%');
            });
        }

        $users = $query->paginate($perPage)->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'keyword' => $keyword,
            'perPage' => $perPage,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'employee_code' => 'nullable|string|max:30',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,hr',
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.unique' => 'Email này đã tồn tại trong hệ thống.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
        ]);

        $role = $request->input('role');
        $rawCode = trim((string) $request->input('employee_code', ''));

        if ($rawCode == '') {
            $employeeCode = $this->generateEmployeeCode($role);
        } else {
            $employeeCode = strtoupper($rawCode);
            $codeExists = User::where('employee_code', $employeeCode)->exists();

            if ($codeExists == TRUE) {
                return back()
                    ->withInput()
                    ->with('error', 'Mã nhân viên ' . $employeeCode . ' đã tồn tại.');
            }
        }

        User::create([
            'employee_code' => $employeeCode,
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => Hash::make($request->input('password')),
            'role' => $role,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.users')
            ->with('success', 'Đã tạo tài khoản ' . $employeeCode . ' thành công.');
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        if ($user->id == Auth::id()) {
            return redirect()
                ->route('admin.users')
                ->with('error', 'Bạn không thể tự khóa tài khoản của chính mình.');
        }

        if ($user->is_active == TRUE) {
            $user->is_active = false;
            $message = 'Đã khóa tài khoản ' . $user->email . '.';
        } else {
            $user->is_active = true;
            $message = 'Đã mở khóa tài khoản ' . $user->email . '.';
        }

        $user->save();

        return redirect()
            ->route('admin.users')
            ->with('success', $message);
    }

    public function resetPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'new_password' => 'required|string|min:6',
        ], [
            'new_password.required' => 'Vui lòng nhập mật khẩu mới.',
            'new_password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
        ]);

        $user->password = Hash::make($request->input('new_password'));
        $user->save();

        return redirect()
            ->route('admin.users')
            ->with('success', 'Đã đặt lại mật khẩu mới cho tài khoản ' . $user->email . '.');
    }

    private function generateEmployeeCode(string $role): string
    {
        $prefix = 'HR-';

        if ($role == 'admin') {
            $prefix = 'AD-';
        }

        $isUnique = false;
        $code = '';

        while ($isUnique == FALSE) {
            $randomNumber = rand(100, 999);
            $code = $prefix . $randomNumber;
            $exists = User::where('employee_code', $code)->exists();

            if ($exists == FALSE) {
                $isUnique = true;
            }
        }

        return $code;
    }
}
