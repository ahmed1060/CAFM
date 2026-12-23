import { Stack } from "@chakra-ui/react";

import UserProfileForm from "../components/UserProfileForm";
import ChangePassword from "../components/ChangePassword";
import CompanyInformation from "../components/CompanyInformation";
import NotificationSettings from "../components/NotificationSettings";
import PpmSettings from "../components/PpmSettings";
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

      {/* company information: the server lets only holders of this permission read or change it */}
      <PermissionGuard permission="companies.configure_settings">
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

      {/* PPM rules of the company: the same server rule as the company information */}
      <PermissionGuard permission="companies.configure_settings">
        <PpmSettings />
      </PermissionGuard>

      {/* company-wide 2FA: the same server rule as the company information */}
      <PermissionGuard permission="companies.configure_settings">
        {<SecuritySettings />}
      </PermissionGuard>
    </Stack>
  );
}

export default GeneralSettengs;
