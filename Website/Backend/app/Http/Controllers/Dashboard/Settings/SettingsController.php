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
        // The same permissions as the company form.
        $this->middleware('permission:' . PermissionEnum::COMPANIES_CONFIGURE_SETTINGS);
        $this->middleware('permission:' . PermissionEnum::COMPANIES_TOGGLE_2FA)->only('updateSecurity');
    }

    /**
     * Update the Client Information section (company name, emails, phone).
     * Needs companies.configure_settings.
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
     * Needs companies.configure_settings.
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
     * Needs companies.configure_settings and companies.toggle_2fa.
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
