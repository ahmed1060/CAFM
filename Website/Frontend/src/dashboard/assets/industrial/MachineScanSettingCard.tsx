// V7 / CAFM Industrial (S2, decision M2): the site's "Require machine scan" setting, on the site's
// Overview tab. Who can edit sites (sites.edit) switches it; PUT /sites/{id}/industrial-settings.
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseSwitch from "@/core/components/ui/form/BaseSwitch";
import { usePermissions } from "@/core/hooks/usePermissions";
import Axios from "@/core/api/API";
import { HStack, Text, VStack } from "@chakra-ui/react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { LuScanLine } from "react-icons/lu";

interface Props {
  siteId: string | number;
  requireMachineScan?: boolean;
}

export default function MachineScanSettingCard({ siteId, requireMachineScan }: Props) {
  const { t } = useTranslation("assets");
  const { checkPermission } = usePermissions();
  const canEdit = checkPermission("sites.edit");
  const queryClient = useQueryClient();

  const save = useMutation({
    mutationFn: (value: boolean) =>
      Axios.put(`/v1/sites/${siteId}/industrial-settings`, { require_machine_scan: value }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["site-details"] });
      queryClient.invalidateQueries({ queryKey: ["sites"] });
      queryClient.invalidateQueries({ queryKey: ["asset-options"] });
    },
  });

  const checked = save.isPending ? !!save.variables : !!requireMachineScan;

  return (
    <BaseCard
      titleProps={{ display: "flex", alignItems: "center", gap: "2" }}
      title={
        <>
          <LuScanLine /> {t("industrial.scan_title")}
        </>
      }>
      <HStack justify="space-between" alignItems="start" gap="6" pt="2">
        <VStack alignItems="stretch" gap="1">
          <Text fontWeight="medium" fontSize="sm">
            {t("industrial.scan_label")}
          </Text>
          <Text fontSize="xs" color="gray.500">
            {t("industrial.scan_desc")}
          </Text>
        </VStack>
        <BaseSwitch
          checked={checked}
          disabled={!canEdit || save.isPending}
          onCheckedChange={(e) => save.mutate(e.checked)}
        />
      </HStack>
    </BaseCard>
  );
}
