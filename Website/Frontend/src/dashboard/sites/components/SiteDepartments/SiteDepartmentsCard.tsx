import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { usePermissions } from "@/core/hooks/usePermissions";
import { Badge, Button, Checkbox, HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuUsersRound } from "react-icons/lu";
import sitesApi from "../../api/sites.api";

export interface SiteDepartmentOffering {
  id: number;
  name: { en?: string; ar?: string };
  code?: string | null;
  active: boolean;
  offered: boolean;
}

/**
 * Which of the company's departments this site offers (P1-31, D1). New requests and SLAs at the
 * site can only use the ones ticked here.
 */
export default function SiteDepartmentsCard({ siteId }: { siteId: string | number }) {
  const { t } = useTranslation("sites");
  const { data, isLoading } = useQuery<SiteDepartmentOffering[]>({
    queryKey: ["site-departments", String(siteId)],
    queryFn: async () => {
      const res = await sitesApi.get<{ data: { data: SiteDepartmentOffering[] } }>(`/${siteId}/departments`);
      return res.data.data;
    },
  });

  return (
    <BaseCard
      title={
        <HStack>
          <Icon as={LuUsersRound} color="purple.500" />
          <Text>{t("settings.departments.title")}</Text>
        </HStack>
      }
      description={t("settings.departments.description")}>
      {isLoading || !data ? (
        <BaseLoader minH="120px" w="full" />
      ) : (
        <SiteDepartmentsForm
          key={data.map((d) => `${d.id}:${d.offered ? 1 : 0}`).join(",")}
          siteId={siteId}
          offerings={data}
        />
      )}
    </BaseCard>
  );
}

function SiteDepartmentsForm({ siteId, offerings }: { siteId: string | number; offerings: SiteDepartmentOffering[] }) {
  const { t, i18n } = useTranslation("sites");
  const { checkPermission } = usePermissions();
  const canEdit = checkPermission("sites.edit");
  const queryClient = useQueryClient();
  const [selected, setSelected] = useState<number[]>(() => offerings.filter((d) => d.offered).map((d) => d.id));

  const { mutate, isPending } = useMutation({
    mutationFn: (departmentIds: number[]) =>
      sitesApi.put(`/${siteId}/departments`, { department_ids: departmentIds }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["site-departments", String(siteId)] });
      queryClient.invalidateQueries({ queryKey: ["departments"] });
    },
  });

  if (offerings.length === 0) {
    return (
      <Text fontSize="sm" color="fg.muted">
        {t("settings.departments.none")}
      </Text>
    );
  }

  const changed =
    selected.length !== offerings.filter((d) => d.offered).length ||
    offerings.some((d) => d.offered !== selected.includes(d.id));

  const toggle = (id: number, on: boolean) =>
    setSelected((current) => (on ? [...current, id] : current.filter((value) => value !== id)));

  return (
    <VStack alignItems="stretch" gap={3}>
      {offerings.map((department) => (
        <Checkbox.Root
          key={department.id}
          disabled={!canEdit || isPending}
          checked={selected.includes(department.id)}
          onCheckedChange={(e) => toggle(department.id, e.checked === true)}>
          <Checkbox.HiddenInput />
          <Checkbox.Control />
          <Checkbox.Label>
            <HStack gap={2}>
              <Text>
                {department.name?.[i18n.language as "en" | "ar"] || department.name?.en || `#${department.id}`}
              </Text>
              {department.code && <Badge variant="subtle">{department.code}</Badge>}
              {!department.active && (
                <Badge variant="subtle" colorPalette="orange">
                  {t("settings.departments.inactive")}
                </Badge>
              )}
            </HStack>
          </Checkbox.Label>
        </Checkbox.Root>
      ))}
      {selected.length === 0 && (
        <Text fontSize="xs" color="fg.warning">
          {t("settings.departments.none_selected")}
        </Text>
      )}
      {canEdit && (
        <Button
          type="button"
          size="sm"
          alignSelf="flex-end"
          disabled={!changed || isPending}
          loading={isPending}
          onClick={() => mutate(selected)}>
          {t("settings.departments.save")}
        </Button>
      )}
    </VStack>
  );
}
