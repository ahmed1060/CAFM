import BaseAlert from "@/core/components/ui/Alerts/BaseAlert";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { GridItem, HStack, SimpleGrid, Text } from "@chakra-ui/react";
import {
  Controller,
  useFormContext,
  useWatch,
  useFormState,
} from "react-hook-form";
import type { ChecklistFormValues } from "@/dashboard/ppms/types/ppms.types";
import {
  useGetAssetCategories,
  useGetAllAssets,
  useSiteCategoryIds,
} from "@/dashboard/assets/hooks/assetsQueries";
import { categoriesForSite, notUsedAtSite } from "@/dashboard/assets/utils/siteCategories";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { useTranslation } from "react-i18next";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";

interface AssignToAssetsSectionProps {
  /** Editing an existing checklist: it must keep at least one compound. */
  isEdit?: boolean;
  /** The user can list compounds, so the picker can be shown. */
  canPickSites?: boolean;
}

export default function AssignToAssetsSection({
  isEdit = false,
  canPickSites = false,
}: AssignToAssetsSectionProps) {
  const { i18n, t } = useTranslation("ppms");
  const lang = i18n.language as "en" | "ar";

  const { control, setValue } = useFormContext<ChecklistFormValues>();
  const { errors } = useFormState({ control });

  const categoryId = useWatch({
    control,
    name: "category_id",
  });
  const subCategoryId = useWatch({
    control,
    name: "sub_category_id",
  });

  const assetId = useWatch({
    control,
    name: "asset_id",
  });

  const typeId = useWatch({
    control,
    name: "asset_type_id",
  });
  const siteIds = useWatch({
    control,
    name: "site_ids",
  });

  // CC-27: only the categories used at every chosen compound. With none chosen, the server
  // takes the user's current one.
  const { user } = useAuth();
  const { offered, isLoading: loadingOffered } = useSiteCategoryIds(
    siteIds?.length ? siteIds : [user?.data?.current_site_id],
  );
  const siteNote = (value?: string | number | null) =>
    notUsedAtSite(offered, value) ? t("assign_assets.category_not_at_site") : undefined;

  // Level-1 categories
  const { data: categoriesData, isLoading: loadingCats } =
    useGetAssetCategories({ level: 1 });

  // Level-2 sub-categories filtered by parent
  const { data: subCategoriesData, isLoading: loadingSubs } =
    useGetAssetCategories({ level: 2, parent_id: categoryId }, !!categoryId);

  // Level-3 types filtered by sub-category
  const { data: typesData, isLoading: loadingTypes } = useGetAssetCategories(
    { level: 3, parent_id: subCategoryId },
    !!subCategoryId,
  );

  const { data: assets, isLoading: loadingAssets } = useGetAllAssets({});

  // P1-33: the compounds a category checklist is offered at.
  const { data: sitesData, isLoading: loadingSites } = useGetAllSites(
    {},
    { enabled: canPickSites },
  );
  const siteOptions =
    sitesData?.data?.data?.map((site) => ({
      label: site.name[lang] || (site.name.en as string),
      value: String(site.id),
    })) || [];
  const hasAsset = assetId != null && assetId !== 0;

  const categoryOptions =
    categoriesForSite(categoriesData?.data?.data, offered, categoryId).map((c) => ({
      label: c.name[lang],
      value: String(c.id),
    }));

  const subCategoryOptions =
    categoriesForSite(subCategoriesData?.data?.data, offered, subCategoryId).map((c) => ({
      label: c.name[lang],
      value: String(c.id),
    }));

  const typeOptions =
    categoriesForSite(typesData?.data?.data, offered, typeId).map((c) => ({
      label: c.name[lang],
      value: String(c.id),
    }));

  const assetOptions =
    assets?.data?.data?.map((a) => ({
      label: a.name[lang],
      value: String(a.id),
    })) || [];

  return (
    <BaseCard title={t("assign_assets.title")}>
      <SimpleGrid columns={{ base: 1, md: 3 }} gap={4} pt="4">
        {/* compounds (P1-33): an asset checklist follows its asset's compound.
            They come first: the categories below are the ones these compounds use (CC-27). */}
        {canPickSites && (
          <GridItem colSpan={{ base: 1, md: 3 }}>
            {hasAsset ? (
              <BaseField label={t("assign_assets.sites")}>
                <Text fontSize="sm" color="fg.muted">
                  {t("assign_assets.sites_follow_asset")}
                </Text>
              </BaseField>
            ) : (
              <Controller
                control={control}
                name="site_ids"
                rules={{
                  validate: (value) =>
                    !isEdit ||
                    (value?.length ?? 0) > 0 ||
                    t("assign_assets.sites_required"),
                }}
                render={({ field }) => (
                  <BaseField
                    label={t("assign_assets.sites")}
                    helperText={isEdit ? undefined : t("assign_assets.sites_hint")}
                    error={errors.site_ids?.message}>
                    <BaseSelect
                      autoSelectSingle={isEdit}
                      multiple
                      options={siteOptions}
                      placeholder={t("assign_assets.select_sites")}
                      loading={loadingSites}
                      value={field.value ?? []}
                      onValueChange={(e) => field.onChange(e.value.map(String))}
                    />
                  </BaseField>
                )}
              />
            )}
          </GridItem>
        )}

        {/* Category dropdown */}
        <Controller
          control={control}
          name="category_id"
          rules={{
            validate: (value) => {
              if (assetId != null && assetId !== 0) return true;

              return value != null || t("form.errors.category_required");
            },
          }}
          render={({ field }) => (
            <BaseField
              label={t("assign_assets.category")}
              helperText={siteNote(field.value)}
              error={errors.category_id?.message}>
              <BaseSelect
                options={[
                  { label: t("assign_assets.no_categories"), value: "null" },
                  ...categoryOptions,
                ]}
                placeholder={t("assign_assets.select_category")}
                loading={loadingCats || loadingOffered}
                value={
                  field.value !== undefined && field.value !== null
                    ? [String(field.value)]
                    : ["null"]
                }
                disabled={assetId != null && assetId !== 0}
                onValueChange={(e) => {
                  const raw = e.value[0];
                  const val = raw === "null" ? null : Number(raw);
                  field.onChange(val);
                  setValue("sub_category_id", undefined);
                  setValue("asset_type_id", undefined);
                  setValue("asset_id", null);
                  setValue("asset_assignment_type", "category");
                }}
              />
            </BaseField>
          )}
        />
        {/* sub category dropdown */}
        <Controller
          control={control}
          name="sub_category_id"
          render={({ field }) => (
            <BaseField label={t("assign_assets.sub_category")} helperText={siteNote(field.value)}>
              <BaseSelect
                options={subCategoryOptions}
                placeholder={t("assign_assets.select_sub_category")}
                loading={loadingSubs || loadingOffered}
                disabled={!categoryId}
                value={field.value ? [String(field.value)] : []}
                onValueChange={(e) => {
                  field.onChange(Number(e.value[0]));
                  setValue("asset_type_id", undefined);
                  setValue("asset_id", null);
                  setValue("asset_assignment_type", "category");
                }}
              />
            </BaseField>
          )}
        />
        {/* asset type dropdown */}
        <Controller
          control={control}
          name="asset_type_id"
          render={({ field }) => (
            <BaseField label={t("assign_assets.type")} helperText={siteNote(field.value)}>
              <BaseSelect
                options={typeOptions}
                placeholder={t("assign_assets.select_type")}
                loading={loadingTypes || loadingOffered}
                disabled={!subCategoryId}
                value={
                  field.value !== undefined && field.value !== null
                    ? [String(field.value)]
                    : []
                }
                onValueChange={(e) => {
                  const raw = e.value[0];
                  const val =
                    raw === undefined || raw === "" || raw === "null"
                      ? undefined
                      : Number(raw);
                  field.onChange(val);
                  setValue("asset_id", null);
                  setValue("asset_assignment_type", "category");
                }}
              />
            </BaseField>
          )}
        />

        {/* asset dropdown */}
        <Controller
          control={control}
          name="asset_id"
          render={({ field }) => (
            <BaseField label={t("assign_assets.assign_to_asset")}>
              <BaseSelect
                options={[
                  { label: t("assign_assets.no_asset"), value: "null" },
                  ...assetOptions,
                ]}
                placeholder={t("assign_assets.select_asset")}
                loading={loadingAssets}
                disabled={categoryId != null && categoryId !== 0}
                value={
                  field.value !== undefined && field.value !== null
                    ? [String(field.value)]
                    : ["null"]
                }
                onValueChange={(e) => {
                  const raw = e.value[0];
                  const val = raw === "null" ? null : Number(raw);
                  field.onChange(val);
                }}
              />
            </BaseField>
          )}
        />

        {/* assignment preview */}
        {categoryId !== 0 && categoryId !== null && (
          <GridItem colSpan={{ base: 1, md: 3 }}>
            <BaseAlert
              title={t("assign_assets.assignment_preview")}
              status="info">
              <HStack>
                <Text>{t("assign_assets.preview_message")}</Text>
                <Text fontWeight="medium">
                  {categoryOptions.find((c) => Number(c.value) === categoryId)
                    ?.label ?? "—"}
                  {subCategoryId &&
                    ` → ${
                      subCategoryOptions.find(
                        (s) => Number(s.value) === subCategoryId,
                      )?.label
                    }`}
                </Text>
              </HStack>
            </BaseAlert>
          </GridItem>
        )}
      </SimpleGrid>
    </BaseCard>
  );
}
