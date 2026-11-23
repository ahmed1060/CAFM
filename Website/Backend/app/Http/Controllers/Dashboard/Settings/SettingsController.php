<?php

namespace App\Http\Controllers\Dashboard\Settings;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(private CompanyService $companyService)
    {
        $this->middleware('permission:' . PermissionEnum::SETTINGS_CLIENT_INFO)->only('updateClientInfo');
        $this->middleware('permission:' . PermissionEnum::SETTINGS_NOTIFICATION)->only('updateNotificationSettings');
        $this->middleware('permission:' . PermissionEnum::SETTINGS_SECURITY)->only('updateSecurity');
    }

    /**
     * Update the Client Information section (company name, emails, phone).
     * Accessible only to the admin role via the settings.client_info permission.
     */
    public function updateClientInfo(Request $request)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'procurement_email' => ['nullable', 'email', 'max:255'],
            'backoffice_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:255'],
        ]);

        $company = $this->resolveCompany($request);

        $company = $this->companyService->update($company, $data);

        return $this->responseResource(
            \App\Http\Resources\Dashboard\CompanyResource::make($company),
            ['message' => 'Client information updated successfully']
        );
    }

    /**
     * Update the Notification Settings section.
     * Accessible only to the admin role via the settings.notification permission.
     */
    public function updateNotificationSettings(Request $request)
    {
        $data = $request->validate([
            'notification_settings' => ['required', 'array'],
            'notification_settings.email' => ['nullable', 'boolean'],
            'notification_settings.push' => ['nullable', 'boolean'],
            'notification_settings.sla_breach_alerts' => ['nullable', 'boolean'],
            'notification_settings.daily_summary' => ['nullable', 'boolean'],
            'notification_settings.weekly_report' => ['nullable', 'boolean'],
        ]);

        $company = $this->resolveCompany($request);

        $company = $this->companyService->update($company, $data);

        return $this->responseResource(
            \App\Http\Resources\Dashboard\CompanyResource::make($company),
            ['message' => 'Notification settings updated successfully']
        );
    }

    /**
     * Update the Security Settings section (two-factor authentication toggle).
     * Accessible only to the admin role via the settings.security permission.
     */
    public function updateSecurity(Request $request)
    {
        $data = $request->validate([
            'two_factor_required' => ['required', 'boolean'],
        ]);

        $company = $this->resolveCompany($request);

        $company = $this->companyService->update($company, $data);

        return $this->responseResource(
            \App\Http\Resources\Dashboard\CompanyResource::make($company),
            ['message' => 'Security settings updated successfully']
        );
    }

    /**
     * Resolve the company that belongs to the authenticated admin user.
     */
    private function resolveCompany(Request $request): Company
    {
        $user = $request->user();

        $companyId = $user->resolveCompanyIdFromContext();

        abort_if($companyId === null, 403, 'No company context found.');

        /** @var Company|null $company */
        $company = $this->companyService->findFirst(['id' => $companyId], null, true);

        abort_if($company === null, 404, 'Company not found.');

        return $company;
    }
}
