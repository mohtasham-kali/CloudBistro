<?php

namespace App\Services;

use App\Models\TenantGatewayOption;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Mail;
use LogicException;

class TenantMailService
{
    private const OPTIONS = [
        'mail_mailer',
        'mail_host',
        'mail_port',
        'mail_username',
        'mail_password',
        'mail_encryption',
        'mail_from_name',
        'mail_from_email',
    ];

    public function __construct(private TenantContext $tenantContext)
    {
    }

    public function settings(): array
    {
        $tenantId = $this->tenantContext->requireCurrent()->getKey();

        $options = TenantGatewayOption::query()
            ->where('tenant_id', $tenantId)
            ->where('gateway_type', 'mail')
            ->where('gateway_id', 0)
            ->whereIn('option', self::OPTIONS)
            ->get()
            ->mapWithKeys(fn (TenantGatewayOption $option) => [$option->option => $option->value])
            ->all();

        return ['mail_mailer' => 'smtp'] + $options;
    }

    public function update(array $values): array
    {
        $tenantId = $this->tenantContext->requireCurrent()->getKey();

        foreach ($values as $key => $value) {
            if (!in_array($key, self::OPTIONS, true)) {
                continue;
            }

            TenantGatewayOption::query()->updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'gateway_type' => 'mail',
                    'gateway_id' => 0,
                    'option' => $key,
                ],
                ['value' => (string) $value]
            );
        }

        return $this->settings();
    }

    public function mailer()
    {
        $settings = $this->settings();
        $required = ['mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_encryption', 'mail_from_name', 'mail_from_email'];

        foreach ($required as $key) {
            if (!isset($settings[$key]) || trim((string) $settings[$key]) === '') {
                throw new LogicException('Tenant SMTP settings are incomplete; email delivery is disabled.');
            }
        }

        $encryption = strtolower((string) $settings['mail_encryption']);
        if (!in_array($encryption, ['ssl', 'tls', 'starttls'], true)) {
            throw new LogicException('Tenant SMTP encryption must be ssl or tls.');
        }

        $mailer = Mail::build([
            'transport' => 'smtp',
            'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
            'host' => $settings['mail_host'],
            'port' => (int) $settings['mail_port'],
            'username' => $settings['mail_username'],
            'password' => $settings['mail_password'],
            'timeout' => 15,
        ]);

        $mailer->alwaysFrom($settings['mail_from_email'], $settings['mail_from_name']);

        return $mailer;
    }

    public function send(string|array $recipients, $mailable): void
    {
        $this->mailer()->to($recipients)->send($mailable);
    }
}
