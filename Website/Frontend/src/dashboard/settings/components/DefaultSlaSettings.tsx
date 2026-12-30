import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import BaseSwitch from "@/core/components/ui/form/BaseSwitch";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import {
  useGetCompanyDefaultSlas,
  useUpdateCompanyDefaultSlas,
} from "@/dashboard/companies/hooks/companyDefaultSla";
import { useGetAllCompanies } from "@/dashboard/companies/hooks/companiesQueries";
import { useUserQuery } from "@/dashboard/auth/hooks/auth.hooks";
import { slaPriorityOptions } from "@/dashboard/sites/utils/sites.constants";
import {
  Badge,
  Box,
  Button,
  HStack,
  Input,
  SimpleGrid,
  Skeleton,
  Text,
  VStack,
} from "@chakra-ui/react";
import { useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { LuTimer } from "react-icons/lu";
import {
  SLA_MINUTE_FIELDS,
  defaultSlaAccess,
  defaultSlaErrors,
  defaultSlaFormRows,
  defaultSlaPayload,
  type DefaultSlaApiRow,
  type DefaultSlaFormRow,
  type SlaMinuteField,
} from "../utils/defaultSla";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

// P1-29: the company-wide default SLA, used for a site with no SLA of its own.
export default function DefaultSlaSettings() {
  const { t } = useTranslation("settings");
  const { user } = useAuth();
  const { data: me } = useUserQuery();
  const role = (me as { data?: { role?: string } } | undefined)?.data?.role;
  const { permissions } = usePermissions();
  const access = defaultSlaAccess(permissions);
  // Only the super admin has no company of their own, so only they pick one.
  const isSuperAdmin = role === "super_admin";
  const ownCompanyId = user?.data?.current_site?.company?.id;

  const [pickedCompanyId, setPickedCompanyId] = useState<number | undefined>();
  const companyId = isSuperAdmin ? pickedCompanyId : ownCompanyId;

  const { data: companies, isFetching: isFetchingCompanies } = useGetAllCompanies(
    {},
    { enabled: isSuperAdmin },
  );
  const companyOptions = useMemo(
    () =>
      (companies?.data?.data ?? []).map((company) => ({
        label: company.name,
        value: String(company.id),
      })),
    [companies],
  );

  const { data, isLoading, dataUpdatedAt } = useGetCompanyDefaultSlas(
    access ? companyId : undefined,
  );

  if (!access) return null;

  return (
    <BaseCard
      title={
        <HStack>
          <LuTimer />
          {t("default_sla.title")}
        </HStack>
      }
      description={t("default_sla.description")}
      borderRadius="xl"
    >
      <VStack alignItems="stretch" gap={4} pt={2}>
        {isSuperAdmin && (
          <BaseField label={t("default_sla.company")}>
            <BaseSelect
              autoSelectSingle
              loading={isFetchingCompanies}
              variant="subtle"
              placeholder={t("default_sla.pick_company")}
              value={pickedCompanyId ? [String(pickedCompanyId)] : [""]}
              onValueChange={(event) => {
                const value = event.value[0];
                setPickedCompanyId(value ? Number(value) : undefined);
              }}
              options={companyOptions}
            />
          </BaseField>
        )}

        {!companyId ? (
          <Text color="fg.muted" fontSize="sm">
            {isSuperAdmin ? t("default_sla.pick_company") : t("default_sla.no_company")}
          </Text>
        ) : isLoading ? (
          <VStack gap={3}>
            {[1, 2, 3, 4].map((i) => (
              <Skeleton key={i} h="56px" w="full" rounded="lg" />
            ))}
          </VStack>
        ) : (
          // A new key starts the form again from what the server holds.
          <DefaultSlaForm
            key={`${companyId}-${dataUpdatedAt}`}
            companyId={companyId}
            saved={data?.data?.data}
            canEdit={access === "edit"}
          />
        )}
      </VStack>
    </BaseCard>
  );
}

interface DefaultSlaFormProps {
  companyId: number;
  saved?: DefaultSlaApiRow[];
  canEdit: boolean;
}

function DefaultSlaForm({ companyId, saved, canEdit }: DefaultSlaFormProps) {
  const { t } = useTranslation("settings");
  const priorities = useEnumOptions(slaPriorityOptions);
  const { mutate: save, isPending } = useUpdateCompanyDefaultSlas(companyId);
  const [rows, setRows] = useState<DefaultSlaFormRow[]>(() => defaultSlaFormRows(saved));
  const [showErrors, setShowErrors] = useState(false);
  const errors = defaultSlaErrors(rows);

  const setEnabled = (priority: number, enabled: boolean) =>
    setRows((current) =>
      current.map((row) => (row.priority === priority ? { ...row, enabled } : row)),
    );
  const setValue = (priority: number, field: SlaMinuteField, value: string) =>
    setRows((current) =>
      current.map((row) =>
        row.priority === priority
          ? { ...row, values: { ...row.values, [field]: value } }
          : row,
      ),
    );

  const onSave = () => {
    if (Object.keys(errors).length > 0) {
      setShowErrors(true);
      return;
    }
    save(defaultSlaPayload(rows));
  };

  return (
    <>
      {rows.map((row) => {
        const option = priorities.find((item) => item.value === String(row.priority));
        return (
          <Box key={row.priority} borderWidth="1px" rounded="lg" p={3}>
            <HStack justify="space-between">
              <Badge colorPalette={option?.color}>{option?.label}</Badge>
              <HStack gap={2}>
                <Text fontSize="sm" color="fg.muted">
                  {row.enabled ? t("default_sla.on") : t("default_sla.no_sla")}
                </Text>
                <BaseSwitch
                  aria-label={t("default_sla.toggle", { priority: option?.label })}
                  checked={row.enabled}
                  disabled={!canEdit}
                  onCheckedChange={(event) => setEnabled(row.priority, event.checked)}
                />
              </HStack>
            </HStack>
            {row.enabled && (
              <SimpleGrid columns={{ base: 1, sm: 2, lg: 4 }} gap={3} pt={3}>
                {SLA_MINUTE_FIELDS.map((field) => {
                  const error = showErrors ? errors[`${row.priority}.${field}`] : undefined;
                  return (
                    <BaseField
                      key={field}
                      label={t(`default_sla.fields.${field}`)}
                      error={error ? t("default_sla.min_minutes") : undefined}
                    >
                      <Input
                        borderRadius="lg"
                        variant="subtle"
                        type="number"
                        min={1}
                        step={1}
                        inputMode="numeric"
                        readOnly={!canEdit}
                        value={row.values[field]}
                        onChange={(event) => setValue(row.priority, field, event.target.value)}
                      />
                    </BaseField>
                  );
                })}
              </SimpleGrid>
            )}
          </Box>
        );
      })}
      {canEdit ? (
        <HStack justify="flex-end">
          <Button onClick={onSave} loading={isPending}>
            {t("default_sla.save")}
          </Button>
        </HStack>
      ) : (
        <Text color="fg.muted" fontSize="sm">
          {t("default_sla.read_only")}
        </Text>
      )}
    </>
  );
}
