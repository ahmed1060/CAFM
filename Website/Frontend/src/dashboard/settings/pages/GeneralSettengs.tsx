import { Stack } from "@chakra-ui/react";

import UserProfileForm from "../components/UserProfileForm";
import ChangePassword from "../components/ChangePassword";
import CompanyInformation from "../components/CompanyInformation";
import NotificationSettings from "../components/NotificationSettings";
import SecuritySettings from "../components/SecuritySettings";
import DefaultSlaSettings from "../components/DefaultSlaSettings";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";

function GeneralSettengs() {
  return (
    <Stack gap="5" p="5">
      {/* permission for user profile */}
      <PermissionGuard permission="settings.client_info">
        <UserProfileForm />
      </PermissionGuard>
      {/* change password */}
      <PermissionGuard permission="settings.security">
        <ChangePassword />
      </PermissionGuard>

      {/* permission for company information */}
      <PermissionGuard permission="settings.client_info">
        <CompanyInformation />
      </PermissionGuard>

      {/* P1-29: company default SLA, shown to holders of default_sla.view */}
      <PermissionGuard permission="default_sla.view">
        <DefaultSlaSettings />
      </PermissionGuard>

      {/* permission for notification settings */}
      <PermissionGuard permission="settings.notification">
        <NotificationSettings />
      </PermissionGuard>

      {/* permission for security settings */}
      <PermissionGuard permission="settings.security">
        {<SecuritySettings />}
      </PermissionGuard>
    </Stack>
  );
}

export default GeneralSettengs;
