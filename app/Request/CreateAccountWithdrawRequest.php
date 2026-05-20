<?php

declare(strict_types=1);

namespace App\Request;

use App\Enum\PixKeyType;
use App\Enum\WithdrawMethod;
use Hyperf\Validation\Request\FormRequest;
use Hyperf\Validation\Rule;

class CreateAccountWithdrawRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'method' => ['required', 'string', Rule::in([WithdrawMethod::PIX->value])],
            'pix' => ['required', 'array'],
            'pix.type' => ['required', 'string', Rule::in([PixKeyType::EMAIL->value])],
            'pix.key' => ['required', 'string', 'email', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,13}(\.\d{1,2})?$/'],
            'schedule' => ['nullable', 'date_format:Y-m-d H:i', 'after:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'method.required' => 'O método de saque é obrigatório.',
            'method.in' => 'Atualmente só existe a opção de saque via PIX.',

            'pix.required' => 'Os dados do PIX são obrigatórios.',
            'pix.array' => 'Os dados do PIX devem ser enviados em formato válido.',

            'pix.type.required' => 'O tipo da chave PIX é obrigatório.',
            'pix.type.in' => 'Atualmente só é permitido PIX com chave do tipo email.',

            'pix.key.required' => 'A chave PIX é obrigatória.',
            'pix.key.email' => 'A chave PIX deve ser um e-mail válido.',
            'pix.key.max' => 'A chave PIX deve ter no máximo 255 caracteres.',

            'amount.required' => 'O valor do saque é obrigatório.',
            'amount.numeric' => 'O valor do saque deve ser numérico.',
            'amount.gt' => 'O valor do saque deve ser maior que zero.',
            'amount.regex' => 'O valor do saque deve ter no máximo 13 dígitos inteiros e 2 casas decimais.',

            'schedule.date_format' => 'O agendamento deve usar o formato YYYY-MM-DD HH:mm.',
            'schedule.after' => 'Não é permitido agendar saque para uma data no passado.',
        ];
    }
}