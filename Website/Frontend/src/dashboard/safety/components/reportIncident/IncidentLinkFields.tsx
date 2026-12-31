// IC-12: the building and floor the incident happened at. Both are optional; the server checks
// them the same way.
import { Button, GridItem, HStack, Icon } from "@chakra-ui/react";
import { Controller, useWatch } from "react-hook-form";
import type { Control, FieldErrors, UseFormSetValue } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { LuRotateCcw } from "react-icons/lu";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect, {
  type BaseSelectOptionsType,
} from "@/core/components/ui/form/BaseSelect";
import { usePermissions } from "@/core/hooks/usePermissions";
import {
  useGetBuildings,
  useGetFloors,
} from "@/dashboard/requests/hooks/requestsQueries";
import type { IncidentFormValues, IncidentType } from "../../types/safety.types";

interface Props {
  control: Control<IncidentFormValues>;
  setValue: UseFormSetValue<IncidentFormValues>;
  errors: FieldErrors<IncidentFormValues>;
  /** The saved incident, whose building or floor may no longer be in the lists. */
  incident?: IncidentType;
}

type Named = { id: number; name: { en: string; ar?: string } | string };

export default function IncidentLinkFields({ control, setValue, errors, incident }: Props) {
  const { t, i18n } = useTranslation("safety");
  const lang = i18n.language === "ar" ? "ar" : "en";
  const { checkPermission } = usePermissions();

  const [siteId, buildingId, floorId] = useWatch({
    control,
    name: ["site_id", "building_id", "floor_id"],
  });

  // The server lets these two read a site's buildings.
  const readsBuildings =
    checkPermission("sites.view_list") || checkPermission("corrective_requests.view_list");
  const { data: buildings, isLoading: loadingBuildings } = useGetBuildings(
    readsBuildings && siteId ? { site_id: siteId } : {},
  );
  const { data: floors, isLoading: loadingFloors } = useGetFloors(buildingId, {
    enabled: readsBuildings,
  });

  const nameOf = (item: Named) =>
    typeof item.name === "string" ? item.name : item.name?.[lang] || item.name?.en || "";
  // The saved choice stays readable after it was moved or deleted.
  const withSaved = (
    options: BaseSelectOptionsType[],
    chosen: string,
    saved?: { id: number } | null,
    label?: string,
  ) =>
    saved && String(saved.id) === chosen && !options.some((o) => o.value === chosen)
      ? [{ value: chosen, label: label ?? "" }, ...options]
      : options;

  const buildingOptions = withSaved(
    ((buildings?.data?.data ?? []) as Named[]).map((b) => ({ value: String(b.id), label: nameOf(b) })),
    buildingId,
    incident?.building,
    incident?.building ? nameOf(incident.building) : "",
  );
  const floorOptions = withSaved(
    ((floors?.data?.data ?? []) as Named[]).map((f) => ({ value: String(f.id), label: nameOf(f) })),
    floorId,
    incident?.floor,
    incident?.floor ? nameOf(incident.floor) : "",
  );
  if (!siteId || !readsBuildings) return null;

  const clear = () => {
    setValue("building_id", "", { shouldDirty: true });
    setValue("floor_id", "", { shouldDirty: true });
  };

  return (
    <>
      {readsBuildings && (
        <BaseField
          label={t("report_incident.fields.building")}
          error={errors.building_id?.message}>
          <Controller
            control={control}
            name="building_id"
            render={({ field }) => (
              <BaseSelect
                placeholder={t("report_incident.placeholders.building")}
                options={buildingOptions}
                loading={loadingBuildings}
                value={field.value ? [field.value] : []}
                onValueChange={(e: any) => {
                  field.onChange(e.value[0] ?? "");
                  setValue("floor_id", "", { shouldDirty: true });
                }}
              />
            )}
          />
        </BaseField>
      )}

      {readsBuildings && (
        <BaseField label={t("report_incident.fields.floor")} error={errors.floor_id?.message}>
          <Controller
            control={control}
            name="floor_id"
            render={({ field }) => (
              <BaseSelect
                placeholder={t("report_incident.placeholders.floor")}
                options={buildingId ? floorOptions : []}
                loading={!!buildingId && loadingFloors}
                disabled={!buildingId}
                value={field.value ? [field.value] : []}
                onValueChange={(e: any) => field.onChange(e.value[0] ?? "")}
              />
            )}
          />
        </BaseField>
      )}

      {(buildingId || floorId) && (
        <GridItem colSpan={{ base: 1, md: 2 }}>
          <HStack justify="flex-end">
            <Button type="button" variant="ghost" colorPalette="red" size="xs" onClick={clear}>
              <Icon>
                <LuRotateCcw />
              </Icon>
              {t("report_incident.actions.clear_links")}
            </Button>
          </HStack>
        </GridItem>
      )}
    </>
  );
}
