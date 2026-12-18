<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary()->default(1)->comment('Identificador fixo do registro único');

            $table->string('app_name', 120)->default('ITAM')->comment('Nome do sistema exibido na interface e nos e-mails');
            $table->string('timezone', 64)->default('America/Sao_Paulo')->comment('Fuso horário padrão das datas');
            $table->string('locale', 10)->default('pt_BR')->comment('Idioma padrão da interface');
            $table->string('date_format', 20)->default('d/m/Y')->comment('Formato de exibição de datas');
            $table->string('time_format', 20)->default('H:i')->comment('Formato de exibição de horas');
            $table->char('currency', 3)->default('BRL')->comment('Moeda padrão (ISO 4217) para valores de ativos');

            $table->string('logo_path')->nullable()->comment('Caminho da logomarca no tema claro');
            $table->string('logo_dark_path')->nullable()->comment('Caminho da logomarca no tema escuro');
            $table->string('favicon_path')->nullable()->comment('Caminho do favicon exibido na aba do navegador');
            $table->string('default_theme', 16)->default('system')->comment('Tema padrão: system, light ou dark');
            $table->boolean('layout_boxed')->default(false)->comment('Limita a largura do layout a um container centralizado');
            $table->boolean('content_centralizer')->default(false)->comment('Centraliza o conteúdo principal da página');
            $table->boolean('pwa_mode')->default(true)->comment('Navegação SPA com wire:navigate');
            $table->boolean('sidebar_collapsed_default')->default(false)->comment('Sidebar começa recolhida');
            $table->unsignedSmallInteger('dashboard_refresh_seconds')->nullable()->comment('Intervalo de atualização automática do dashboard (null desativa)');
            $table->unsignedSmallInteger('dashboard_default_period_days')->default(30)->comment('Período padrão, em dias, dos indicadores do dashboard');

            $table->unsignedTinyInteger('records_per_page')->default(15)->comment('Quantidade padrão de registros por página');
            $table->json('records_per_page_options')->nullable()->comment('Opções do seletor de paginação');
            $table->unsignedInteger('max_export_records')->default(10000)->comment('Limite de registros por exportação');
            $table->unsignedSmallInteger('audit_log_retention_days')->default(365)->comment('Dias de retenção dos logs de auditoria');
            $table->unsignedSmallInteger('soft_delete_retention_days')->default(90)->comment('Dias até a exclusão definitiva dos itens da lixeira');

            $table->unsignedSmallInteger('session_lifetime_minutes')->default(120)->comment('Minutos de inatividade até a sessão expirar');
            $table->unsignedSmallInteger('password_confirm_timeout_minutes')->default(180)->comment('Minutos até exigir de novo a confirmação de senha');
            $table->unsignedSmallInteger('idle_warning_seconds')->default(60)->comment('Segundos de antecedência do aviso de expiração');
            $table->unsignedTinyInteger('external_request_timeout_seconds')->default(15)->comment('Timeout de chamadas HTTP externas');

            $table->boolean('allow_registration')->default(true)->comment('Permite cadastro público de usuários');
            $table->boolean('require_email_verification')->default(true)->comment('Exige e-mail confirmado para acessar');
            $table->boolean('otp_enabled')->default(true)->comment('Exige código OTP no login');
            $table->unsignedTinyInteger('otp_length')->default(6)->comment('Quantidade de dígitos do OTP');
            $table->unsignedTinyInteger('otp_expires_minutes')->default(5)->comment('Validade do OTP em minutos');
            $table->unsignedTinyInteger('otp_max_attempts')->default(5)->comment('Tentativas antes de invalidar o OTP');
            $table->unsignedTinyInteger('auth_max_attempts')->default(5)->comment('Tentativas de login antes do bloqueio');
            $table->unsignedSmallInteger('auth_lockout_seconds')->default(60)->comment('Tempo base de bloqueio');
            $table->boolean('auth_progressive_lockout')->default(true)->comment('Dobra o tempo de bloqueio a cada reincidência');
            $table->unsignedTinyInteger('password_min_length')->default(10)->comment('Tamanho mínimo da senha');
            $table->boolean('password_require_symbols')->default(true)->comment('Exige caracteres especiais na senha');
            $table->boolean('password_check_uncompromised')->default(true)->comment('Rejeita senhas encontradas em vazamentos');

            $table->longText('terms_of_use')->nullable()->comment('Conteúdo dos Termos de Uso');
            $table->timestamp('terms_of_use_updated_at')->nullable()->comment('Data da última alteração dos Termos de Uso');
            $table->longText('privacy_policy')->nullable()->comment('Conteúdo da Política de Privacidade');
            $table->timestamp('privacy_policy_updated_at')->nullable()->comment('Data da última alteração da Política de Privacidade');
            $table->boolean('require_terms_acceptance')->default(false)->comment('Exige aceite dos termos no cadastro');

            $table->boolean('maintenance_mode')->default(false)->comment('Bloqueia o acesso de usuários comuns');
            $table->text('maintenance_message')->nullable()->comment('Mensagem exibida durante a manutenção');
            $table->boolean('notifications_enabled')->default(true)->comment('Ativa o envio de notificações do sistema');

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete()->comment('Último usuário que alterou as configurações');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
