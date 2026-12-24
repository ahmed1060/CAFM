import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import { useUserQuery } from "@/dashboard/auth/hooks/auth.hooks";
import { useGetAllAssets } from "@/dashboard/assets/hooks/assetsQueries";
import {
  useGetBuildings,
  useGetFloors,
  useGetUnits,
  useGetUnitsByBuilding,
} from "../../hooks/requestsQueries";
import { Controller, useFormContext, useWatch } from "react-hook-form";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import BaseField from "@/core/components/ui/form/BaseField";
import {
  Button,
  HStack,
  Icon,
  Input,
  Textarea,
  VStack,
} from "@chakra-ui/react";
import { LuRotateCcw } from "react-icons/lu";
import type { CreateWorkOrderInputs } from "../../types/requests.types";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { localizedName, useGetDepartmentOptions, worksOnAssetsFor } from "../../hooks/departmentOptionsQuery";
import { usePermissions } from "@/core/hooks/usePermissions";
import { validateCategory } from "../../utils/categoryRequired";

export default function DetailInputs() {
  const { t, i18n } = useTranslation("requests");
    const { checkPermission } = usePermissions();
  

  const [selectedSiteSuberAdmin, setSelectedSiteSuberAdmin] = useState<
    number | null
  >(null);

  const { data: departments, isLoading: loadingDepartments } =
    useGetDepartmentOptions();

  const departmentOptions =
    departments?.map((dep) => ({
      label: localizedName(dep.name, i18n.language),
      value: String(dep.id),
    })) || [];

  const {
    register,
    formState: { errors },
    control,
    unregister,
    setValue,
  } = useFormContext<CreateWorkOrderInputs>();

  const building_id = useWatch({
    control,
    name: "building_id",
  });
  const floor_id = useWatch({
    control,
    name: "floor_id",
  });
  const unit_id = useWatch({
    control,
    name: "unit_id",
  });
  const departmentId = useWatch({
    control,
    name: "department_id",
  });
  const selectedDepartment = departments?.find((dep) => dep.id === departmentId);
  const categoryOptions =
    selectedDepartment?.categories?.map((category) => ({
      label: localizedName(category.name, i18n.language),
      value: String(category.id),
    })) || [];
  // Hard-service departments (maintenance) work on an asset; soft ones don't (contract C3).
  // The API sends service_class as a number; a department with no class set still may pick an
  // asset, since the asset is optional.
  // A role that can't list assets (the client) gets no picker, and no refused call.
  const canListAssets = checkPermission("assets.view_list");
  const worksOnAssets = canListAssets && worksOnAssetsFor(selectedDepartment);

  const hasLocationSelection = Boolean(building_id || floor_id || unit_id);

  const handleClearLocation = () => {
    setValue("building_id", undefined);
    setValue("floor_id", undefined);
    setValue("unit_id", undefined);
  };

  const { data: user, isLoading: loadingUser } = useUserQuery();
  const isSuperAdmin = true;
  const current_site_id = user?.data?.current_site_id || user?.current_site_id;

  const selectedSite = isSuperAdmin ? selectedSiteSuberAdmin : current_site_id;

  const { data: assets, isLoading: loadingAssets } = useGetAllAssets(
    { site_id: selectedSite },
    { enabled: !!selectedSite && canListAssets },
  );

  const { data: sitesData, isFetching: isFetchingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );

  const { data: buildings, isLoading: loadingBuildings } = useGetBuildings({
    enabled: !loadingUser,
    site_id: isSuperAdmin ? selectedSiteSuberAdmin : current_site_id,
  });
  const { data: floors, isLoading: loadingFloors } = useGetFloors(building_id);
  const { data: unitsByFloor, isLoading: loadingUnitsByFloor } = useGetUnits(
    floor_id,
    { enabled: !!floor_id },
  );
  const { data: unitsByBuilding, isLoading: loadingUnitsByBuilding } =
    useGetUnitsByBuilding(building_id, {
      enabled: !floor_id && !!building_id,
    });

  const units = floor_id ? unitsByFloor : unitsByBuilding;
  const loadingUnits = floor_id ? loadingUnitsByFloor : loadingUnitsByBuilding;

  // Dropdown options
  const sitesOptions =
    sitesData?.data?.data?.map((site) => ({
      label: site.name?.[i18n.language as "en" | "ar"] || site.name?.en,
      value: site.id.toString(),
    })) || [];

  const buildingsOptions =
    buildings?.data?.data?.map((b: any) => ({
      label:
        b.name[i18n.language] ||
        b.name["en"] ||
        t("corrective.details.not_available"),
      value: String(b.id),
    })) || [];

  const floorOptions =
    floors?.data.data.map((f: any) => ({
      label:
        f.name[i18n.language] ||
        f.name["en"] ||
        t("corrective.details.not_available"),
      value: String(f.id) as string,
    })) || [];

  const unitsOptions =
    units?.data?.data?.map((u: any) => ({
      label:
        (typeof u.name === "object"
          ? u.name?.[i18n.language] || u.name?.["en"]
          : u.name) ||
        u.unit_name ||
        t("corrective.details.not_available"),
      value: String(u.id) as string,
    })) || [];

  const assetsOptions =
    assets?.data.data.map((asset: any) => ({
      label:
        asset.name[i18n.language as "en" | "ar"] +
          " ⟶ " +
          asset.serial_number ||
        asset.name["en"] + " ⟶ " + asset.serial_number ||
        t("corrective.details.not_available"),
      value: String(asset.id) as string,
    })) || [];

  useEffect(() => {
    // A new department: its own categories, so the old choice goes.
    setValue("department_category_id", null);
    if (!worksOnAssets) {
      setValue("asset_id", 0);
      unregister("asset_id");
      if (current_site_id && !isSuperAdmin) {
        setValue("site_id", current_site_id);
      }
    }
  }, [departmentId, worksOnAssets, unregister, current_site_id, isSuperAdmin]);

  useEffect(() => {
    setValue("building_id", undefined, {
      shouldValidate: true,
    });

    setValue("floor_id", undefined, {
      shouldValidate: true,
    });

    setValue("unit_id", undefined, {
      shouldValidate: true,
    });
  }, [selectedSiteSuberAdmin, setValue]);

  return (
    <VStack gap={4} w="full">
      {/*  Site_ID*/}
      {!isSuperAdmin && (
        <Input
          type="hidden"
          {...register("site_id", {
            required: t("corrective.create.validation.site_required"),
            value: current_site_id,
          })}
        />
      )}

      {/* department: the request's type (P1-31, contract C3) */}
      <Controller
        control={control}
        name="department_id"
        rules={{ required: t("corrective.create.validation.department_required") }}
        render={({ field }) => (
          <BaseField
            label={t("corrective.create.form.department")}
            error={errors.department_id?.message}>
            <BaseSelect
              autoSelectSingle
              loading={loadingDepartments}
              placeholder={t(
                "corrective.create.form.placeholders.select_department",
              )}
              options={departmentOptions || []}
              value={field.value ? [String(field.value)] : []}
              onValueChange={(e) =>
                field.onChange(e.value[0] ? Number(e.value[0]) : undefined)
              }
            />
          </BaseField>
        )}
      />

      {/* category of the chosen department: required when the department has categories,
          like the server's rule (contract C3) */}
      {categoryOptions.length > 0 && (
        <Controller
          control={control}
          name="department_category_id"
          rules={{
            validate: (value) =>
              validateCategory(
                categoryOptions.length,
                value,
                t("corrective.create.validation.category_required"),
              ),
          }}
          render={({ field }) => (
            <BaseField
              label={t("corrective.create.form.category")}
              error={errors.department_category_id?.message}>
              <BaseSelect
                autoSelectSingle
                placeholder={t("corrective.create.form.placeholders.select_category")}
                options={categoryOptions}
                value={field.value ? [String(field.value)] : []}
                onValueChange={(e) =>
                  field.onChange(e.value[0] ? Number(e.value[0]) : null)
                }
              />
            </BaseField>
          )}
        />
      )}

      {/*  Asset and serial number, for departments that work on assets */}
      {worksOnAssets && (
        <HStack w="full" alignItems="start">
          {/*  Asset itemsand & serial number */}
          <BaseField
            label={t("corrective.create.form.asset")}
            error={errors.asset_id?.message}>
            <Controller
              control={control}
              name="asset_id"
              render={({ field }) => (
                <BaseSelect
                  placeholder={t(
                    "corrective.create.form.placeholders.select_asset",
                  )}
                  loading={loadingAssets}
                  options={assetsOptions || []}
                  value={field.value ? [String(field.value)] : []}
                  onValueChange={(e) =>
                    field.onChange(e.value[0] ? Number(e.value[0]) : undefined)
                  }
                />
              )}
            />
          </BaseField>
        </HStack>
      )}

      {/* Description */}
      <BaseField
        label={t("corrective.create.form.description")}
        error={errors.description?.message}>
        <Textarea
          placeholder={t("corrective.create.form.placeholders.description")}
          height="100px"
          {...register("description", {
            required: t("corrective.create.validation.description_required"),
          })}
        />
      </BaseField>

      {/* select site id to SuberAdmin */}
      {isSuperAdmin && (
        <Controller
          control={control}
          name="site_id"
          rules={{ required: t("corrective.create.validation.site_required") }}
          render={({ field }) => (
            <BaseField
              label={t("corrective.create.form.all_sites")}
              error={errors.site_id?.message}>
              <BaseSelect
                autoSelectSingle
                loading={isFetchingSites}
                placeholder={t(
                  "corrective.create.form.placeholders.select_site",
                )}
                options={sitesOptions || []}
                value={field.value ? [String(field.value)] : []}
                onValueChange={(e) => {
                  const value = e.value[0] ? Number(e.value[0]) : undefined;
                  field.onChange(value);
                  setSelectedSiteSuberAdmin(value ?? null);
                }}
              />
            </BaseField>
          )}
        />
      )}

      {/* building, floor, and unit */}
      {((isSuperAdmin && selectedSiteSuberAdmin) || !isSuperAdmin) && (
        <VStack w="full" align="stretch" gap="1">
          {hasLocationSelection && (
            <HStack justify="flex-end" w="full">
              <Button
                type="button"
                variant="ghost"
                colorPalette="red"
                size="xs"
                onClick={handleClearLocation}>
                <Icon>
                  <LuRotateCcw />
                </Icon>
                {t("corrective.create.form.clear_location")}
              </Button>
            </HStack>
          )}
          <HStack w="full" alignItems="start">
            {/*  Building */}
            <BaseField
              label={t("corrective.create.form.building")}
              error={errors.building_id?.message}>
              <Controller
                control={control}
                name="building_id"
                render={({ field }) => (
                  <BaseSelect
                    loading={loadingBuildings}
                    placeholder={t(
                      "corrective.create.form.placeholders.select_building",
                    )}
                    options={buildingsOptions || []}
                    value={field.value ? [String(field.value)] : []}
                    onValueChange={(e) => {
                      field.onChange(
                        e.value[0] ? Number(e.value[0]) : undefined,
                      );
                      setValue("floor_id", undefined);
                      setValue("unit_id", undefined);
                    }}
                  />
                )}
              />
            </BaseField>

            {/*  Floor */}
            {!!building_id && (
              <BaseField
                label={t("corrective.create.form.floor")}
                error={errors.floor_id?.message}>
                <Controller
                  control={control}
                  name="floor_id"
                  render={({ field }) => (
                    <BaseSelect
                      loading={loadingFloors}
                      placeholder={t(
                        "corrective.create.form.placeholders.select_floor",
                      )}
                      options={floorOptions || []}
                      value={field.value ? [String(field.value)] : []}
                      onValueChange={(e) => {
                        field.onChange(
                          e.value[0] ? Number(e.value[0]) : undefined,
                        );
                        setValue("unit_id", undefined);
                      }}
                    />
                  )}
                />
              </BaseField>
            )}

            {/* Unit */}
            {!!building_id && (
              <BaseField
                label={t("corrective.create.form.unit")}
                error={errors.unit_id?.message}>
                <Controller
                  control={control}
                  name="unit_id"
                  render={({ field }) => (
                    <BaseSelect
                      loading={loadingUnits}
                      placeholder={t(
                        "corrective.create.form.placeholders.select_unit",
                      )}
                      options={unitsOptions || []}
                      value={field.value ? [String(field.value)] : []}
                      onValueChange={(e) =>
                        field.onChange(
                          e.value[0] ? Number(e.value[0]) : undefined,
                        )
                      }
                    />
                  )}
                />
              </BaseField>
            )}
          </HStack>
        </VStack>
      )}

      {/* Sub location */}
      <BaseField
        label={t("corrective.create.form.sub_location")}
        error={errors.sub_location?.message}>
        <Input
          variant={"subtle"}
          type="text"
          placeholder={t("corrective.create.form.placeholders.sub_location")}
          {...register("sub_location", {
            // required: t("corrective.create.validation.sub_location_required"),
          })}
        />
      </BaseField>
    </VStack>
  );
}
