// V7 / CAFM Industrial (S1): the Facility / Industrial switch and the industrial fields
// at the top of the asset form. A facility asset sees the form exactly as before.
import { Input, SimpleGrid, VStack } from "@chakra-ui/react";
import { Controller, useFormContext, useFormState, useWatch } from "react-hook-form";
import { useTranslation } from "react-i18next";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import {
  BaseRadioCard,
  BaseRadioCardRoot,
} from "@/core/components/ui/cards/BaseRadioCard";
import { useGetAllAssets } from "../hooks/assetsQueries";
import { useGetProductionLines } from "./productionLines.hooks";
import {
  ASSET_DOMAIN,
  CRITICALITY_OPTIONS,
  INDUSTRIAL_LEVEL,
} from "./industrial.types";

type Values = {
  site_id?: string;
  asset_domain?: string;
  industrial_level?: string;
  parent_id?: string;
  production_line_id?: string;
  line_area?: string;
  line_position?: string;
  criticality?: string;
  asset_code?: string;
};

// Site domain (Dec 22): 1 Facility, 2 Industrial, 3 Both. A Facility-only site can't hold
// Industrial assets; the server refuses it too, so this only saves the user a failed save.
const SITE_DOMAIN_FACILITY = 1;

export default function IndustrialFields({
  siteDomainOf,
}: {
  /** The chosen site's domain, when the form knows it. */
  siteDomainOf?: (siteId?: string) => number | undefined;
} = {}) {
  const { t, i18n } = useTranslation("assets");
  const lang = i18n.language as "en" | "ar";
  const { control, register, setValue } = useFormContext<Values>();
  const { errors } = useFormState<Values>({ control });

  const domain = useWatch({ control, name: "asset_domain" }) || String(ASSET_DOMAIN.FACILITY);
  const level = Number(useWatch({ control, name: "industrial_level" }) || 0);
  const siteId = useWatch({ control, name: "site_id" });

  const industrial = domain === String(ASSET_DOMAIN.INDUSTRIAL);
  const facilityOnlySite = siteDomainOf?.(siteId) === SITE_DOMAIN_FACILITY;
  const isMachine = level === INDUSTRIAL_LEVEL.MACHINE;
  const needsParent = level === INDUSTRIAL_LEVEL.UNIT || level === INDUSTRIAL_LEVEL.COMPONENT;

  // Parent candidates on the same site: machines, and units too for a component.
  // Merge #18: lists are paged at 100 rows (P1-39), so every page is read (useGetAllAssets).
  const parentParams = { asset_domain: ASSET_DOMAIN.INDUSTRIAL, site_id: siteId };
  const { data: machinesData, isFetching: fetchingMachines } = useGetAssetsWhen(
    industrial && needsParent && !!siteId,
    { ...parentParams, industrial_level: INDUSTRIAL_LEVEL.MACHINE },
  );
  const { data: unitsData, isFetching: fetchingUnits } = useGetAssetsWhen(
    industrial && level === INDUSTRIAL_LEVEL.COMPONENT && !!siteId,
    { ...parentParams, industrial_level: INDUSTRIAL_LEVEL.UNIT },
  );
  const { data: linesData, isFetching: fetchingLines } = useGetProductionLines(
    siteId,
    industrial && isMachine && !!siteId,
  );

  const name = (n?: { en: string; ar: string }) => n?.[lang] || n?.en || "";
  const parentOptions = [
    ...(machinesData?.data?.data ?? []).map((a) => ({
      label: `${name(a.name)} (${a.serial_number})`,
      value: String(a.id),
    })),
    ...(unitsData?.data?.data ?? []).map((a) => ({
      label: `${name(a.name)} (${a.serial_number}) · ${t("industrial.level_unit")}`,
      value: String(a.id),
    })),
  ];
  const lineOptions = (linesData?.data?.data ?? []).map((l) => ({
    label: l.code ? `${name(l.name)} (${l.code})` : name(l.name),
    value: String(l.id),
  }));
  const levelOptions = [
    { label: t("industrial.level_machine"), value: String(INDUSTRIAL_LEVEL.MACHINE) },
    { label: t("industrial.level_unit"), value: String(INDUSTRIAL_LEVEL.UNIT) },
    { label: t("industrial.level_component"), value: String(INDUSTRIAL_LEVEL.COMPONENT) },
  ];
  const criticalityOptions = CRITICALITY_OPTIONS.map((c) => ({
    label: t(`industrial.criticality_${c.toLowerCase()}`),
    value: c,
  }));

  return (
    <VStack alignItems="stretch" gap={4}>
      <Controller
        control={control}
        name="asset_domain"
        render={({ field }) => (
          <BaseField
            label={t("industrial.asset_domain")}
            error={
              errors.asset_domain?.message ??
              (facilityOnlySite && industrial ? t("industrial.facility_only_site") : undefined)
            }
            helperText={facilityOnlySite ? t("industrial.facility_only_site") : undefined}>
            <BaseRadioCardRoot
              value={field.value || String(ASSET_DOMAIN.FACILITY)}
              onValueChange={(e) => field.onChange(e.value)}
              w="full">
              <SimpleGrid columns={2} gap={3} w="full">
                <BaseRadioCard
                  value={String(ASSET_DOMAIN.FACILITY)}
                  label={t("industrial.facility")}
                  description={t("industrial.facility_desc")}
                />
                <BaseRadioCard
                  value={String(ASSET_DOMAIN.INDUSTRIAL)}
                  label={t("industrial.industrial")}
                  description={t("industrial.industrial_desc")}
                  disabled={facilityOnlySite && !industrial}
                />
              </SimpleGrid>
            </BaseRadioCardRoot>
          </BaseField>
        )}
      />

      {industrial && (
        <>
          <SimpleGrid columns={{ base: 1, lg: 2 }} gap={4}>
            <Controller
              control={control}
              name="industrial_level"
              render={({ field }) => (
                <BaseField label={t("industrial.level")} error={errors.industrial_level?.message}>
                  <BaseSelect
                    options={levelOptions}
                    placeholder={t("industrial.level_placeholder")}
                    w="full"
                    value={field.value ? [field.value] : []}
                    onValueChange={(e) => {
                      field.onChange(e.value[0] ?? "");
                      setValue("parent_id", "");
                    }}
                    invalid={!!errors.industrial_level}
                  />
                </BaseField>
              )}
            />
            <Controller
              control={control}
              name="criticality"
              render={({ field }) => (
                <BaseField label={t("industrial.criticality")} error={errors.criticality?.message}>
                  <BaseSelect
                    options={criticalityOptions}
                    placeholder={t("industrial.criticality_placeholder")}
                    w="full"
                    value={field.value ? [field.value] : []}
                    onValueChange={(e) => field.onChange(e.value[0] ?? "")}
                  />
                </BaseField>
              )}
            />
          </SimpleGrid>

          {/* Asset ID (Dec 23): the plant's own number for the asset, unique at the site. The parts file finds machines by it. */}
          <BaseField label={t("industrial.asset_code")} helperText={t("industrial.asset_code_help")} error={errors.asset_code?.message}>
            <Input maxLength={100} placeholder={t("industrial.asset_code_placeholder")} {...register("asset_code")} />
          </BaseField>

          {needsParent && (
            <Controller
              control={control}
              name="parent_id"
              render={({ field }) => (
                <BaseField
                  label={
                    level === INDUSTRIAL_LEVEL.UNIT
                      ? t("industrial.parent_machine")
                      : t("industrial.parent_machine_or_unit")
                  }
                  helperText={!siteId ? t("industrial.choose_site_first") : undefined}
                  error={errors.parent_id?.message}>
                  {/* CC-26 (trial merge of v2): a unit or component needs a parent, so the only one fills itself. */}
                  <BaseSelect
                    autoSelectSingle
                    loading={fetchingMachines || fetchingUnits}
                    options={parentOptions}
                    placeholder={t("industrial.parent_placeholder")}
                    w="full"
                    value={field.value ? [field.value] : []}
                    onValueChange={(e) => field.onChange(e.value[0] ?? "")}
                    invalid={!!errors.parent_id}
                  />
                </BaseField>
              )}
            />
          )}

          {isMachine && (
            <>
              <Controller
                control={control}
                name="production_line_id"
                render={({ field }) => (
                  <BaseField
                    label={t("industrial.line")}
                    helperText={
                      !siteId
                        ? t("industrial.choose_site_first")
                        : !fetchingLines && lineOptions.length === 0
                          ? t("industrial.no_lines_yet")
                          : undefined
                    }
                    error={errors.production_line_id?.message}>
                    <BaseSelect
                      loading={fetchingLines}
                      options={lineOptions}
                      placeholder={t("industrial.line_placeholder")}
                      w="full"
                      value={field.value ? [field.value] : []}
                      onValueChange={(e) => field.onChange(e.value[0] ?? "")}
                    />
                  </BaseField>
                )}
              />
              <SimpleGrid columns={{ base: 1, lg: 2 }} gap={4}>
                <BaseField label={t("industrial.area")} error={errors.line_area?.message}>
                  <Input placeholder={t("industrial.area_placeholder")} {...register("line_area")} />
                </BaseField>
                <BaseField label={t("industrial.position")} error={errors.line_position?.message}>
                  <Input
                    type="number"
                    min={1}
                    placeholder={t("industrial.position_placeholder")}
                    {...register("line_position")}
                  />
                </BaseField>
              </SimpleGrid>
            </>
          )}
        </>
      )}
    </VStack>
  );
}

/** Every page of the asset list, only when needed. */
function useGetAssetsWhen(enabled: boolean, params: Record<string, unknown>) {
  return useGetAllAssets(params, { enabled });
}
