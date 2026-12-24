import BaseCard from "@/core/components/ui/cards/BaseCard";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { useEditCompany } from "@/dashboard/companies/hooks/companiesMutations";
import { useGetCompanyById } from "@/dashboard/companies/hooks/companiesQueries";
import { Button, HStack, Skeleton, Text, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuCalendarClock } from "react-icons/lu";
import OrientationSwitch from "./OrientationSwitch";

/** PPM rules of the user's company. The lock is off unless a company turns it on. */
export default function PpmSettings() {
  const { t } = useTranslation("settings");
  const { user } = useAuth();
  const { checkPermission } = usePermissions();
  const companyId = user?.data?.current_site?.company?.id;

  const { data, isLoading } = useGetCompanyById(companyId || 0, {
    enabled: !!companyId && checkPermission("companies.configure_settings"),
  });
  const company = data?.data?.data;
  const { mutate: updateCompany, isPending } = useEditCompany();

  const saved = company?.lock_late_ppm_assignment ?? false;
  // null until the user moves the switch, so the saved value shows as soon as it loads.
  const [edited, setEdited] = useState<boolean | null>(null);
  const lockLate = edited ?? saved;

  return (
    <BaseCard
      title={
        <HStack>
          <LuCalendarClock />
          {t("ppm.title")}
        </HStack>
      }
      borderRadius="xl">
      {isLoading ? (
        <Skeleton h="56px" mt={4} rounded="lg" />
      ) : (
        <VStack pt="4" gap="4" align="stretch">
          <OrientationSwitch
            borderBottomWidth="0px"
            title={t("ppm.lock_late")}
            description={t("ppm.lock_late_description")}
            checked={lockLate}
            onToggle={setEdited}
            disabled={!company}
          />
          {company && (
            <Text fontSize="sm" color="fg.muted">
              {t("ppm.applies_to", { company: company.name })}
            </Text>
          )}
          <Button
            alignSelf="flex-start"
            loading={isPending}
            disabled={!company || lockLate === saved}
            onClick={() =>
              company &&
              updateCompany(
                { id: company.id, lock_late_ppm_assignment: lockLate },
                { onSuccess: () => setEdited(null) },
              )
            }>
            {t("ppm.save")}
          </Button>
        </VStack>
      )}
    </BaseCard>
  );
}
