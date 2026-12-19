<?php
namespace App\Http\Controllers;

use App\Models\Firewall;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class LoginController extends Controller
{

    public function login(Request $request)
    {

        //Login Attempt Count
        $attempt   = Session::get("login", 0);
        $RateLimit = get_option('max_login_attempt') ?? 5; //max attempt is 5

        $validated = $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $credentials = [
            'username' => $validated['username'],
            'password' => $request['password'],
        ];
        $credentials2 = [
            'email'    => $validated['username'],
            'password' => $request['password'],
        ];
        $credentials3 = [
            'phone'    => $validated['username'],
            'password' => $request['password'],
        ];

        if (Auth::attempt($credentials) || Auth::attempt($credentials2) || Auth::attempt($credentials3)) {

            $role = Auth::user()->is_admin;

            if ($role == 1) {

                // Update last_login timestamp
                $user             = User::find(Auth::user()->id);
                $user->last_login = now(); // Assuming `last_login` is a datetime field
                $user->save();

                $role = $user->user_role;

                return json_encode([
                    "login"   => true,
                    "message" => "Login Successfully",
                ]);
            } else {
                $attempt++;
                Auth::logout();
                return json_encode([
                    "login"   => false,
                    "message" => "Forbidden",
                ]);
            }
        } else {

            $attempt++;
            Session::put("login", $attempt);
            Session::save();

            if ($attempt >= $RateLimit) {
                $userIp                = get_client_ip();
                $existingFirewallEntry = Firewall::where('ip_address', $userIp)->first();
                if (! $existingFirewallEntry) { //problem detected here
                    $firewall             = new Firewall;
                    $firewall->ip_address = $userIp;
                    $firewall->type       = 'Black_listed';
                    $firewall->comments   = 'IP Blocked due to multiple failed login attempts';
                    $firewall->save();
                }
                Session::forget("login");
                Session::save();
                //check if white listed here
                if ($existingFirewallEntry->type != "White_listed") {
                    return json_encode([
                        "login"   => false,
                        "message" => "You ip has been blocked due to multiple failed login attempts",
                    ]);
                }

            }

            return json_encode([
                "login"   => false,
                "message" => "Invalid Username Or Password",
            ]);
        }
    }

    public function logout(Request $request)
    {
        return redirect(route("backend.login"))->with(Auth::logout());
    }

    public function forget(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required',
        ]);

        // Check rate limiting for OTP requests
        $otpAttempts = session('otp_attempts', 0);

        // Limit to 2 attempts
        if ($otpAttempts >= 2) {
            return json_encode([
                "login"   => false,
                "message" => "Too many OTP requests. Please contact the admin of the website.",
            ]);
        }

        // Check if the user exists based on email, username, or phone
        $user = User::where('email', '=', $request->username)
            ->orWhere('username', '=', $request->username)
            ->orWhere('phone', '=', $request->username)
            ->first();

        if ($user) {
            // Generate a 4-digit OTP code
            $code = rand(1111, 9999);
            session(['otp_code' => $code]);
            session(['otp_user_id' => $user->id]);
            session(['otp_generated_at' => now()]);        // Store the timestamp of OTP generation
            session(['otp_attempts' => $otpAttempts + 1]); // Increment attempts on successful OTP send

            sendMail($code, $user->email, $user->name);

            return json_encode([
                "login"   => true,
                "message" => "A 4 digit code has been sent to your email successfully. Please try to enter it.",
            ]);
        } else {
            return json_encode([
                "login"   => false,
                "message" => "Invalid User",
            ]);
        }
    }

    public function verify_forget(Request $request)
    {
        $id = $request->session()->get('otp_user_id');

        // Verify OTP and check expiration
        if (
            $request->session()->has('otp_code') &&
            $request->session()->get('otp_code') == $request->otp
        ) {

            // Check if OTP has expired (e.g., 2 minutes)
            $otpGeneratedAt = $request->session()->get('otp_generated_at');
            if ($otpGeneratedAt && now()->greaterThan(\Carbon\Carbon::parse($otpGeneratedAt)->addMinutes(2))) {
                // OTP expired
                $request->session()->forget('otp_code');
                $request->session()->forget('otp_user_id');
                return json_encode([
                    "login"   => false,
                    "message" => "OTP has expired. Please request a new one.",
                ]);
            }

            if (strlen($request->new_password) < 4) {
                return json_encode([
                    "login"   => false,
                    "message" => "Invalid Password",
                ]);
            }

            // Check if the user still exists before updating the password
            $user = User::find($id);
            if (! $user) {
                return json_encode([
                    "login"   => false,
                    "message" => "User not found",
                ]);
            }

            // Update the user's password
            $credentials = [
                'password' => Hash::make($request->new_password),
            ];
            $user->update($credentials);

            // Clear the OTP and user ID from the session
            $request->session()->forget('otp_code');
            $request->session()->forget('otp_user_id');

            return json_encode([
                "login"   => true,
                "message" => "Password Updated",
            ]);
        } else {
            // Increment the OTP attempts count
            $request->session()->increment('otp_attempts');

            return json_encode([
                "login"   => false,
                "message" => "Invalid OTP",
            ]);
        }
    }
}
