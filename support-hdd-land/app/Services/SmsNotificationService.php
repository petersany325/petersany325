<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Reception;
use App\Models\SmsLog;
use App\Models\SmsStatusRule;
use App\Support\ReceiptSmsRouting;
use Illuminate\Support\Facades\Auth;

class SmsNotificationService
{
    public function __construct(private NiazpardazSmsService $sms)
    {
    }

    public function masterEnabled(): bool
    {
        return AppSetting::getValue('sms_master_enabled', '1') !== '0';
    }

    public function placeholderMap(SmsStatusRule $rule, Reception $reception): array
    {
        $reception->loadMissing(['customer', 'faultType', 'technician']);
        $customer = $reception->customer;
        $device = trim(implode(' ', array_filter([
            $reception->product_name,
            $reception->brand,
            $reception->model,
        ]))) ?: 'دستگاه تعمیری';
        $fault = $reception->reported_fault
            ?: ($reception->final_fault ?: ($reception->faultType?->name ?: '—'));
        $shop = AppSetting::getValue('invoice_shop_name', 'سرزمین هارد');
        $amount = number_format((int) $reception->total_amount);

        return [
            '{customer_name}' => $customer?->name ?? 'مشتری',
            '{phone}' => $customer?->phone ?? '',
            '{ticket_no}' => $reception->ticket_no ?? '',
            '{receipt_no}' => $reception->receipt_no ?? '',
            '{device}' => $device,
            '{brand}' => $reception->brand ?? '',
            '{model}' => $reception->model ?? '',
            '{serial}' => $reception->serial_number ?: '—',
            '{fault}' => $fault,
            '{status}' => $rule->title,
            '{amount}' => $amount,
            '{price}' => $amount,
            '{shop_name}' => $shop,
            '{technician}' => $reception->technician?->name ?? '—',
            '{approval_url}' => '',
            '{approval_code}' => '',
        ];
    }

    public function renderTemplate(?string $template, SmsStatusRule $rule, Reception $reception): string
    {
        return strtr((string) $template, $this->placeholderMap($rule, $reception));
    }

    public function render(SmsStatusRule $rule, Reception $reception): string
    {
        return $this->renderTemplate($rule->message_template, $rule, $reception);
    }

    public function preview(SmsStatusRule $rule, Reception $reception): string
    {
        return $this->render($rule, $reception);
    }

    /**
     * @return array{ok:bool,skipped?:bool,message:string,log?:SmsLog}
     */
    public function sendForReception(Reception $reception, SmsStatusRule $rule, bool $force = false): array
    {
        if (! $this->masterEnabled()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'ارسال پیامک در سطح سیستم خاموش است.'];
        }

        if (! $force && ! $rule->auto_send) {
            return ['ok' => false, 'skipped' => true, 'message' => 'ارسال خودکار این وضعیت خاموش است.'];
        }

        if (! $rule->is_active) {
            return ['ok' => false, 'skipped' => true, 'message' => 'این وضعیت غیرفعال است.'];
        }

        // Hidden rules (مثل مبلغ مشخص شد) فقط با force از تریگرهای خاص ارسال می‌شوند
        if ($rule->is_hidden && ! $force) {
            return ['ok' => false, 'skipped' => true, 'message' => 'این وضعیت مخفی است.'];
        }

        $notes = [];
        $customerOk = null;
        $route = ReceiptSmsRouting::customerAudience(
            $reception->admission_type,
            null,
            null,
            ReceiptSmsRouting::isExitEvent($rule->status_key, $reception->status, (bool) $rule->on_price)
        );

        if ($force || $rule->auto_send) {
            $customerOk = $this->dispatch($reception, $rule, 'customer', (string) $rule->message_template);
            $sentLabel = ($customerOk['audience'] ?? '') === 'representative'
                ? 'پیامک نماینده ارسال شد'
                : 'پیامک مشتری ارسال شد';
            $failLabel = ($customerOk['audience'] ?? '') === 'representative' ? 'پیامک نماینده' : 'پیامک مشتری';
            $notes[] = ($customerOk['ok'] ?? false)
                ? $sentLabel
                : ($failLabel.': '.($customerOk['message'] ?? 'ناموفق'));
        }

        // Representative receipts have one recipient. The coworker toggle stays for everyone else.
        if (! $route['exclusive'] && $rule->send_coworker && trim((string) $rule->coworker_message_template) !== '') {
            $coworker = $this->dispatch($reception, $rule, 'coworker', (string) $rule->coworker_message_template);
            $notes[] = ($coworker['ok'] ?? false)
                ? 'پیامک همکار ارسال شد'
                : ('پیامک همکار: '.($coworker['message'] ?? 'ناموفق'));
        }

        $ok = (bool) ($customerOk['ok'] ?? false);

        return [
            'ok' => $ok,
            'message' => implode(' | ', $notes),
            'log' => $customerOk['log'] ?? null,
        ];
    }

    private function dispatch(Reception $reception, SmsStatusRule $rule, string $audience, string $template): array
    {
        $reception->loadMissing(['customer', 'technician']);

        if ($audience === 'coworker') {
            $phone = $reception->technician?->phone;
            if (! $phone) {
                return ['ok' => false, 'audience' => 'coworker', 'message' => 'شماره تعمیرکار/همکار موجود نیست.'];
            }
        } else {
            $route = ReceiptSmsRouting::customerAudience(
                $reception->admission_type,
                $reception->customer?->phone,
                Auth::user()?->phone,
                ReceiptSmsRouting::isExitEvent($rule->status_key, $reception->status, (bool) $rule->on_price)
            );
            $audience = $route['audience'];
            $phone = $route['phone'];
            if (! $phone) {
                return ['ok' => false, 'audience' => $audience, 'message' => $route['missing']];
            }
            if (trim($template) === '') {
                return ['ok' => false, 'skipped' => true, 'audience' => $audience, 'message' => 'متن پیامک مشتری خالی است.'];
            }
        }

        $message = $this->renderTemplate($template, $rule, $reception);
        $result = $this->sms->send($phone, $message);

        $log = SmsLog::create([
            'reception_id' => $reception->id,
            'customer_id' => $reception->customer_id,
            'sms_status_rule_id' => $rule->id,
            'sent_by' => Auth::id(),
            'phone' => $phone,
            'status_key' => $rule->status_key,
            'audience' => $audience,
            'message' => $message,
            'ok' => (bool) ($result['ok'] ?? false),
            'provider_message' => $result['message'] ?? null,
        ]);

        return [
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? '',
            'audience' => $audience,
            'log' => $log,
        ];
    }

    public function sendOnCreate(Reception $reception): ?array
    {
        $rule = SmsStatusRule::findOnCreate() ?: SmsStatusRule::findForStatus('received');
        if (! $rule) {
            return null;
        }

        return $this->sendForReception($reception, $rule);
    }

    public function sendOnStatusChange(Reception $reception, string $statusKey, bool $sendSms): ?array
    {
        if (! $sendSms) {
            return ['ok' => false, 'skipped' => true, 'message' => 'ارسال پیامک برای این تغییر وضعیت انتخاب نشد.'];
        }

        $rule = SmsStatusRule::findForStatus($statusKey);
        if (! $rule) {
            return ['ok' => false, 'skipped' => true, 'message' => 'قانون پیامک برای این وضعیت تعریف نشده است.'];
        }

        return $this->sendForReception($reception, $rule, force: true);
    }

    public function sendOnPriceSet(Reception $reception, bool $force = false): ?array
    {
        if (! $reception->hasCostSet()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'مبلغ هنوز مشخص نیست.'];
        }

        // Only auto-create approval links for configured services (surgery/recovery/…)
        $requires = app(CostApprovalService::class)->receptionRequiresApproval($reception);
        if (! $requires && ! $force) {
            // Legacy plain price SMS without approval link
            $rule = SmsStatusRule::findOnPrice();
            if (! $rule) {
                return null;
            }
            if (! $rule->auto_send && ! $rule->on_price) {
                return null;
            }

            return $this->sendForReception($reception, $rule, force: true);
        }

        try {
            $result = app(CostApprovalService::class)->requestAndSend(
                $reception,
                null,
                true,
                force: $force || $requires
            );
            if ($result['ok'] ?? false) {
                $smsOk = array_key_exists('sms_ok', $result)
                    ? (bool) $result['sms_ok']
                    : true;

                return [
                    'ok' => $smsOk,
                    'sms_ok' => $smsOk,
                    'message' => $result['message'] ?? 'لینک تأیید هزینه ارسال شد.',
                    'log' => $result['log'] ?? null,
                    'approval' => $result['approval'] ?? null,
                ];
            }

            return [
                'ok' => false,
                'message' => $result['message'] ?? 'ساخت لینک تأیید ناموفق بود.',
            ];
        } catch (\Throwable $e) {
            // fall through to legacy price SMS
        }

        $rule = SmsStatusRule::findOnPrice();
        if (! $rule) {
            return null;
        }

        if (! $force && ! $rule->auto_send && ! $rule->on_price) {
            return null;
        }

        return $this->sendForReception($reception, $rule, force: true);
    }

    /**
     * SMS for group delivery — send to pickup phone using delivered template (or custom text).
     */
    public function sendGroupDeliverySms(string $phone, string $pickupName, $receptions, string $audience = 'customer'): array
    {
        if (! $this->masterEnabled()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'ارسال پیامک خاموش است.'];
        }

        $lines = ["سلام {$pickupName}", 'تحویل گروهی سرزمین هارد:'];
        $sum = 0;
        foreach ($receptions as $r) {
            $sum += (int) $r->total_amount;
            $lines[] = sprintf(
                '%s | سریال %s | مبلغ %s',
                $r->ticket_no,
                $r->serial_number ?: '—',
                number_format((int) $r->total_amount)
            );
        }
        $lines[] = 'جمع: '.number_format($sum).' تومان';
        $message = implode("\n", $lines);

        $result = $this->sms->send($phone, $message);
        $first = $receptions->first();
        SmsLog::create([
            'reception_id' => $first?->id,
            'customer_id' => $first?->customer_id,
            'sms_status_rule_id' => null,
            'sent_by' => Auth::id(),
            'phone' => $phone,
            'status_key' => 'group_delivery',
            'audience' => $audience,
            'message' => $message,
            'ok' => (bool) ($result['ok'] ?? false),
            'provider_message' => $result['message'] ?? null,
        ]);

        return [
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? '',
        ];
    }
}
