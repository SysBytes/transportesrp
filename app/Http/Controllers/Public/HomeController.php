<?php

namespace App\Http\Controllers\Public;

use App\Actions\Public\CreateContactInquiryAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactInquiryRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('public.home');
    }

    public function storeInquiry(
        StoreContactInquiryRequest $request,
        CreateContactInquiryAction $createInquiry,
    ): RedirectResponse {
        $createInquiry->execute($request->validated());

        return redirect()
            ->to(route('home') . '#cotizar')
            ->with(
                'inquiry_success',
                '¡Solicitud recibida! Nuestro equipo comercial y operativo se pondrá en contacto contigo muy pronto.',
            );
    }
}
