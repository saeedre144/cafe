<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AccessController extends Controller
{
    public function login(Request $r)
    {
        $fields = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($fields + ['admin' => 1])) {
            throw ValidationException::withMessages(['email' => 'ایمیل یا رمز عبور اشتباه است.']);
        }
        $r->session()->regenerate();

        return ['ok' => true];
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return ['ok' => true];
    }

    public function captcha(Request $r)
    {
        $im = imagecreatetruecolor(165, 56);
        imagefill($im, 0, 0, 0xF8F3E7);
        for ($i = 0; $i < 180; $i++) {
            imagesetpixel($im, random_int(0, 164), random_int(0, 55), 0xC0BEAA);
        }
        $answer = '';
        $letters = 'ABCDEFGHJKMNPQRSTUVWXYZ';
        for ($i = 0; $i < 4; $i++) {
            $letter = $letters[random_int(0, strlen($letters) - 1)];
            $answer .= $letter;
            $ch = imagecreate(12, 18);
            imagecolortransparent($ch, imagecolorallocate($ch, 248, 243, 231));
            imagestring($ch, 5, 1, 1, $letter, imagecolorallocate($ch, 18, 65, 56));
            $ch = imagerotate(imagescale($ch, 31), random_int(-15, 15), 0xF8F3E7);
            imagecopy($im, $ch, 5 + 38 * $i, random_int(0, 5), 0, 0, imagesx($ch), imagesy($ch));
        }
        for ($i = 0; $i < 4; $i++) {
            imageline($im, 0, random_int(0, 55), 164, random_int(0, 55), 0xB78362);
        }
        $r->session()->put('challenge', [$answer, time()]);
        ob_start();
        imagepng($im);

        return response(ob_get_clean(), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'no-store']);
    }
}
