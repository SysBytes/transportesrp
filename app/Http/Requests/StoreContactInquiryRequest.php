<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreContactInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function getRedirectUrl(): string
    {
        return route('home') . '#cotizar';
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (mixed $value): ?string => $value !== null && trim((string) $value) !== ''
            ? trim(strip_tags((string) $value))
            : null;

        $email = $clean($this->input('email'));

        $this->merge([
            'full_name' => $clean($this->input('full_name')),
            'company_name' => $clean($this->input('company_name')),
            'phone' => $clean($this->input('phone')),
            'email' => $email !== null ? mb_strtolower($email) : null,
            'origin_city' => $clean($this->input('origin_city')),
            'destination_city' => $clean($this->input('destination_city')),
            'cargo_type' => $clean($this->input('cargo_type')),
            'message' => $clean($this->input('message')),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'min:7', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
            'origin_city' => ['nullable', 'string', 'max:120'],
            'destination_city' => ['nullable', 'string', 'max:120'],
            'cargo_type' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'website_url' => ['nullable', 'string', 'max:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'email' => 'Ingresa un correo electrónico válido.',
            'min' => 'El campo :attribute debe tener al menos :min caracteres.',
            'max' => 'El campo :attribute no puede superar los :max caracteres.',
            'website_url.max' => 'No se pudo procesar la solicitud. Intenta nuevamente.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'full_name' => 'nombre completo',
            'company_name' => 'empresa',
            'phone' => 'teléfono / WhatsApp',
            'email' => 'correo electrónico',
            'origin_city' => 'ciudad de origen',
            'destination_city' => 'ciudad de destino',
            'cargo_type' => 'tipo de carga',
            'message' => 'mensaje o detalles de la carga',
        ];
    }
}
