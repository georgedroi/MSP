<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetAdminLanguage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Switch the back office between English and Chinese for this browser.
 */
class AdminLanguageController extends Controller
{
    /**
     * Keep the picked language for this browser and go back to the page the switch was pressed on.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'language' => ['required', 'string', Rule::in(SetAdminLanguage::LANGUAGES)],
        ]);

        return redirect()->back(fallback: route('admin.dashboard.index'))
            ->withCookie(cookie()->forever(SetAdminLanguage::COOKIE, $data['language'], secure: $request->isSecure(), httpOnly: true, sameSite: 'lax'));
    }
}
