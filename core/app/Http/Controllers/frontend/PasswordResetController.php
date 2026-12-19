<?php
namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PasswordResetController extends Controller
{
    public function showLinkRequestForm()
    {

        return view('frontend.modules.auth.passwords.otp_form');
    }

    //otp send by sms

    //  public function sendResetLinkEmail(Request $request)
    // {
    //     $request->validate([
    //         'phone' => 'required|string|max:15|min:11',
    //     ]);

    //     $otpAttempts = session('frontend_otp_attempts', 0);
    //     if ($otpAttempts >= 2) {
    //         return back()->withErrors(['phone' => 'Too many OTP requests. Please try again later.']);
    //     }

    //     $user = User::where('phone', $request->phone)->first();
    //     if (!$user) {
    //         return back()->withErrors(['phone' => 'User not found with this phone number.']);
    //     }

    //     $code = rand(1111, 9999);
    //     session(['frontend_otp_code' => $code]);
    //     session(['frontend_otp_user_id' => $user->id]);
    //     session(['frontend_otp_generated_at' => now()]);
    //     session(['frontend_otp_attempts' => $otpAttempts + 1]);

    //     $smsService = app(\App\Services\SmsService::class);
    //     $message = "Your EnglishMoja password reset OTP is: " . $code;
    //     $smsService->sendSms($user->phone, $message);

    //     return redirect()->route('password.request', ['otpSend' => 'true'])
    //         ->with('success', 'OTP sent to your Phone Number. Please enter it to reset password.');
    // }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $otpAttempts = session('frontend_otp_attempts', 0);
        if ($otpAttempts >= 2) {
            return back()->withErrors(['email' => 'Too many OTP requests. Please try again later.']);
        }

        $user = User::where('email', $request->email)->first();
        if (! $user) {
            return back()->withErrors(['email' => 'User not found with this email address.']);
        }

        $code = rand(1111, 9999);
        session(['frontend_otp_code' => $code]);
        session(['frontend_otp_user_id' => $user->id]);
        session(['frontend_otp_generated_at' => now()]);
        session(['frontend_otp_attempts' => $otpAttempts + 1]);

        sendMail($code, $user->email, $user->name);

        return redirect()->route('password.request', ['otpSend' => 'true'])
            ->with('success', 'OTP sent to your Email Address. Please enter it to reset password.');
    }

    public function showResetForm($token, Request $request)
    {
        return redirect()->route('password.request');
    }

    public function reset(Request $request)
    {
        $request->validate([
            'otp'      => 'required|string|min:4|max:6',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $id = $request->session()->get('frontend_otp_user_id');

        if (! $request->session()->has('frontend_otp_code') ||
            $request->session()->get('frontend_otp_code') != $request->otp) {
            return back()->withErrors(['otp' => 'Invalid OTP.']);
        }

        $otpGeneratedAt = $request->session()->get('frontend_otp_generated_at');
        if ($otpGeneratedAt && now()->greaterThan(\Carbon\Carbon::parse($otpGeneratedAt)->addMinutes(2))) {
            $request->session()->forget('frontend_otp_code');
            $request->session()->forget('frontend_otp_user_id');
            $request->session()->forget('frontend_otp_generated_at');
            return back()->withErrors(['otp' => 'OTP has expired. Please request a new one.']);
        }

        $user = User::find($id);
        if (! $user) {
            return back()->withErrors(['otp' => 'User not found.']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        $request->session()->forget('frontend_otp_code');
        $request->session()->forget('frontend_otp_user_id');
        $request->session()->forget('frontend_otp_generated_at');

        return redirect()->route('login')->with('success', 'Password reset successful. Please login.');
    }
}
