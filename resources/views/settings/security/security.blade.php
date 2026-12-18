<form wire:submit="save" class="space-y-6">
    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Autenticação e OTP') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Controle de cadastro público, verificação de e-mail e código único de acesso.') }}</flux:text>
            </div>

            <div class="space-y-4">
                <flux:switch
                    wire:model="allow_registration"
                    :label="__('Permitir cadastro público')"
                    :description="__('Libera a criação de novas contas pela tela de registro.')"
                />

                <flux:switch
                    wire:model="require_email_verification"
                    :label="__('Exigir verificação de e-mail')"
                    :description="__('Exige e-mail confirmado antes de acessar o sistema.')"
                />

                <flux:switch
                    wire:model="otp_enabled"
                    :label="__('Ativar código OTP no login')"
                    :description="__('Solicita um código temporário enviado por e-mail ao entrar.')"
                />
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <flux:input
                    wire:model="otp_length"
                    type="number"
                    min="4"
                    max="8"
                    required
                    :label="__('Dígitos do OTP')"
                    :description="__('Quantidade de dígitos do código (4 a 8).')"
                />

                <flux:input
                    wire:model="otp_expires_minutes"
                    type="number"
                    min="1"
                    max="60"
                    required
                    :label="__('Validade do OTP (minutos)')"
                    :description="__('Tempo de expiração do código enviado.')"
                />

                <flux:input
                    wire:model="otp_max_attempts"
                    type="number"
                    min="1"
                    max="20"
                    required
                    :label="__('Tentativas máximas de OTP')"
                    :description="__('Tentativas incorretas antes de invalidar o código.')"
                />
            </div>
        </div>
    </flux:card>

    <flux:card>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Bloqueio e Política de Senhas') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Limites de tentativa de login e requisitos mínimos de senha.') }}</flux:text>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <flux:input
                    wire:model="auth_max_attempts"
                    type="number"
                    min="1"
                    max="20"
                    required
                    :label="__('Tentativas de login')"
                    :description="__('Tentativas antes do bloqueio temporário.')"
                />

                <flux:input
                    wire:model="auth_lockout_seconds"
                    type="number"
                    min="10"
                    max="3600"
                    required
                    :label="__('Tempo base de bloqueio (segundos)')"
                    :description="__('Duração inicial do bloqueio após exceder tentativas.')"
                />

                <flux:input
                    wire:model="password_min_length"
                    type="number"
                    min="8"
                    max="64"
                    required
                    :label="__('Tamanho mínimo da senha')"
                    :description="__('Mínimo de caracteres exigidos (8 a 64).')"
                />
            </div>

            <div class="space-y-4">
                <flux:switch
                    wire:model="auth_progressive_lockout"
                    :label="__('Bloqueio progressivo')"
                    :description="__('Dobra o tempo de bloqueio a cada reincidência.')"
                />

                <flux:switch
                    wire:model="password_require_symbols"
                    :label="__('Exigir símbolos na senha')"
                    :description="__('Exige pelo menos um caractere especial.')"
                />

                <flux:switch
                    wire:model="password_check_uncompromised"
                    :label="__('Verificar senhas vazadas')"
                    :description="__('Rejeita senhas encontradas em bases de vazamentos.')"
                />
            </div>

            <div class="flex items-center justify-end gap-4">
                <flux:button variant="primary" type="submit">
                    {{ __('Salvar') }}
                </flux:button>
            </div>
        </div>
    </flux:card>
</form>
