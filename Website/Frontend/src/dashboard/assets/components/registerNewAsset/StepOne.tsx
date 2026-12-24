import { Input, SimpleGrid, VStack } from "@chakra-ui/react";
import {
  useFormContext,
  Controller,
  useWatch,
  useFormState,
} from "react-hook-form";
import { useGetAssetCategories, useSiteCategoryIds } from "../../hooks/assetsQueries";
import { categoriesForSite, notUsedAtSite } from "../../utils/siteCategories";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import type { AssetFormValues } from "./RegisterNewAssetModal";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router";
import { assetStatusOptions } from "../../utils/assets.constants";

import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { usePermissions } from "@/core/hooks/usePermissions";
import IndustrialFields from "../../industrial/IndustrialFields";

const UNDER_MAINTENANCE = 2; // AssetStatusEnum::UNDER_MAINTENANCE

export default function StepOne({ isEdit = false }: { isEdit?: boolean }) {
  const { t, i18n } = useTranslation("assets");
  const currentLang = i18n.language as "en" | "ar";
  const { id } = useParams();
  const { register, control, getValues } = useFormContext<AssetFormValues>();
  const { checkPermission } = usePermissions();
  const { errors } = useFormState<AssetFormValues>({ control });

  const watchCategoryId = useWatch({
    control,
    name: "category_id",
    defaultValue: getValues("category_id") || "",
  });

  const watchSubCategoryId = useWatch({
    control,
    name: "sub_category_id",
    defaultValue: getValues("sub_category_id") || "",
  });

  const watchTypeId = useWatch({
    control,
    name: "type_id",
    defaultValue: getValues("type_id") || "",
  });

  const watchSiteId = useWatch({
    control,
    name: "site_id",
    defaultValue: getValues("site_id") || "",
  });

  // CC-27: only the categories the chosen site uses.
  const { offered, isLoading: isLoadingSiteCategories } = useSiteCategoryIds([watchSiteId]);
  const siteNote = (value?: string) => (notUsedAtSite(offered, value) ? t("modals.form.category_not_at_site") : undefined);

  const subCategoryEnabled = !!watchCategoryId;

  const typeEnabled = !!watchSubCategoryId;

  const { data: categoriesData, isFetching: isFetchingCategories } =
    useGetAssetCategories({
      level: 1,
    });

  const { data: subCategoriesData, isFetching: isFetchingSubCategories } =
    useGetAssetCategories(
      {
        level: 2,
        parent_id: watchCategoryId,
      },
      subCategoryEnabled,
    );
  const { data: typesData, isFetching: isFetchingTypes } =
    useGetAssetCategories(
      {
        level: 3,
        parent_id: watchSubCategoryId,
      },
      typeEnabled,
    );

  const { data: sitesData, isFetching: isFetchingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );

  const sitesOptions =
    sitesData?.data?.data?.map((site) => ({
      label: site.name?.[currentLang] || site.name?.en,
      value: site.id.toString(),
    })) || [];

  const categoriesOptions =
    categoriesForSite(categoriesData?.data?.data, offered, watchCategoryId).map((category) => ({
      label: category.name?.[currentLang] || category.name?.en,
      value: category.id.toString(),
    }));

  const subCategoriesOptions =
    categoriesForSite(subCategoriesData?.data?.data, offered, watchSubCategoryId).map((category) => ({
      label: category.name?.[currentLang] || category.name?.en,
      value: category.id.toString(),
    }));

  const typesOptions =
    categoriesForSite(typesData?.data?.data, offered, watchTypeId).map((category) => ({
      label: category.name?.[currentLang] || category.name?.en,
      value: category.id.toString(),
    }));

  return (
    <VStack alignItems="stretch" gap={4}>
      {/* P1-34 (INT-05): an asset never moves to another site, so the site is read-only on edit.
          When a new asset is added from a site page, the route gives the site and the field stays hidden.
          It comes first: the categories below are the site's own (CC-27). */}
      {(isEdit || !id) && (
        <Controller
          control={control}
          name="site_id"
          render={({ field }) => (
            <BaseField
              label={t("modals.form.site")}
              helperText={isEdit ? t("modals.form.site_locked") : undefined}
              error={errors.site_id?.message}>
              <BaseSelect
                autoSelectSingle
                loading={isFetchingSites}
                options={sitesOptions || []}
                placeholder={t("modals.form.site_placeholder")}
                w="full"
                disabled={isEdit}
                value={field.value ? [field.value] : []}
                onValueChange={(e) => field.onChange(e.value[0] ?? "")}
                invalid={!!errors.site_id}
              />
            </BaseField>
          )}
        />
      )}
      <Controller
        control={control}
        name="category_id"
        render={({ field }) => (
          <BaseField
            label={t("modals.form.category")}
            helperText={siteNote(field.value)}
            error={errors.category_id?.message}>
            <BaseSelect
              autoSelectSingle
              loading={isFetchingCategories || isLoadingSiteCategories}
              options={categoriesOptions || []}
              placeholder={t("modals.form.category_placeholder")}
              w="full"
              value={field.value ? [field.value] : []}
              onValueChange={(e) => {
                field.onChange(e.value[0] ?? "");
              }}
              invalid={!!errors.category_id}
            />
          </BaseField>
        )}
      />
      {/* asset status Drop down */}
      <Controller
        control={control}
        name="status"
        render={({ field }) => (
          <BaseField
            label={t("modals.form.status") || "Status"}
            error={errors.status?.message}>
            <BaseSelect
              loading={isFetchingCategories}
              // V7 / CAFM Industrial (S2): "Under Maintenance" comes from the asset's work
              // orders, so it is offered only to show an asset that already has it.
              options={assetStatusOptions
                .filter((opt) => opt.value !== UNDER_MAINTENANCE || Number(field.value) === UNDER_MAINTENANCE)
                .map((opt) => ({
                ...opt,
                label: t(
                  `status.${opt.label.toLowerCase().replace(/ /g, "_")}`,
                ),
              }))}
              placeholder={t("modals.form.status_placeholder")}
              w="full"
              value={field.value ? [field.value] : []}
              onValueChange={(e) => {
                field.onChange(e.value[0] ?? "");
              }}
              invalid={!!errors.status}
            />
          </BaseField>
        )}
      />

      {/* {(subCategoryEnabled || !!watchSubCategoryId) && ( */}
      <Controller
        control={control}
        name="sub_category_id"
        render={({ field }) => (
          <BaseField
            label={t("modals.form.sub_category")}
            helperText={siteNote(field.value)}
            error={errors.sub_category_id?.message}>
            <BaseSelect
              loading={isFetchingSubCategories || isLoadingSiteCategories}
              options={[...(subCategoriesOptions || [])]}
              placeholder={t("modals.form.sub_category_placeholder")}
              w="full"
              value={field.value ? [field.value] : []}
              onValueChange={(e) => {
                field.onChange(e.value[0] ?? "");
              }}
              invalid={!!errors.sub_category_id}
            />
          </BaseField>
        )}
      />
      {/* )} */}
      {(typeEnabled || !!watchTypeId) && (
        <Controller
          control={control}
          name="type_id"
          render={({ field }) => (
            <BaseField
              label={t("modals.form.type")}
              helperText={siteNote(field.value)}
              error={errors.type_id?.message}>
              <BaseSelect
                loading={isFetchingTypes || isLoadingSiteCategories}
                options={typesOptions || []}
                placeholder={t("modals.form.type_placeholder")}
                w="full"
                value={field.value ? [field.value] : []}
                onValueChange={(e) => {
                  field.onChange(e.value[0] ?? "");
                }}
                invalid={!!errors.type_id}
              />
            </BaseField>
          )}
        />
      )}
      {/* V7 / CAFM Industrial (S1): after the site (now first, CC-27), which the parent and line lists need */}
      <IndustrialFields
        siteDomainOf={(siteId) =>
          sitesData?.data?.data?.find((site) => String(site.id) === String(siteId))?.site_domain
        }
      />
      <BaseField
        label={t("modals.form.asset_name_en")}
        error={errors.name?.en?.message}>
        <Input
          placeholder={t("modals.form.asset_name_en")}
          {...register("name.en")}
        />
      </BaseField>
      <BaseField
        label={t("modals.form.asset_name_ar")}
        error={errors.name?.ar?.message}>
        <Input
          placeholder={t("modals.form.asset_name_ar")}
          {...register("name.ar")}
        />
      </BaseField>
      <SimpleGrid columns={{ base: 1, lg: 2 }} gap={4}>
        <BaseField
          label={t("modals.form.manufacturer")}
          error={errors.manufacturer?.message}>
          <Input
            placeholder={t("modals.form.manufacturer")}
            {...register("manufacturer")}
          />
        </BaseField>
        <BaseField label={t("modals.form.model")} error={errors.model?.message}>
          <Input placeholder={t("modals.form.model")} {...register("model")} />
        </BaseField>
      </SimpleGrid>
    </VStack>
  );
}
