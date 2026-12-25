import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { Button, GridItem, Input, SimpleGrid } from "@chakra-ui/react";
import React, { useEffect, useState } from "react";
import { FaHashtag } from "react-icons/fa6";
import {
  useGetAssetCategories,
  useGetAssetsTemplate,
} from "../../hooks/assetsQueries";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { Controller, useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { usePermissions } from "@/core/hooks/usePermissions";

interface ReserveSerialNumberFormData {
  category_code: string;
  site_code: string;
  count: number;
}

export default function ReserveSerialNumberModal() {
  const { t } = useTranslation("assets");
  const [open, setOpen] = React.useState(false);
  const { checkPermission } = usePermissions();

  const {
    control,
    handleSubmit,
    watch,
    formState: { errors },
  } = useForm<ReserveSerialNumberFormData>({
    defaultValues: {
      category_code: "",
      site_code: "",
      count: 1,
    },
  });

  const { data, isFetching: isFetchingCategories } = useGetAssetCategories({});
  const { data: sitesData, isFetching: isFetchingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );
  const categoriesOptions =
    data?.data?.data?.map((category) => ({
      label: category.code,
      value: category.code,
    })) || [];
  const sitesOptions =
    sitesData?.data?.data?.map((site) => ({
      label: site.site_code,
      value: site.site_code,
    })) || [];
  const currentCount = watch("count");
  const values = watch();
  const [enabled, setEnabled] = useState(false);
  const {
    data: template,
    isFetching: isTemplateLoading,
    isSuccess: isTemplateReady,
  } = useGetAssetsTemplate(enabled, values);

  useEffect(() => {
    if (isTemplateReady && template) {
      // Axios returns the blob in 'data' property of the response
      const responseData = (template as any).data;
      const blob =
        responseData instanceof Blob ? responseData : new Blob([responseData]);
      const url = window.URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.setAttribute(
        "download",
        `Reserved_Serials_${values.category_code || "Template"}.xlsx`,
      );
      document.body.appendChild(link);
      link.click();
      link.remove();
      window.URL.revokeObjectURL(url);
      setEnabled(false);
    }
  }, [isTemplateReady, template, values.category_code]);

  const onSubmit = () => {
    setEnabled(true);
  };

  return (
    <>
      <Button size="xs" onClick={() => setOpen(true)}>
        <FaHashtag />
        {t("modals.reserve_serial_number")}
      </Button>
      <BaseDialog
        size="xl"
        placement="top"
        title={t("modals.reserve_serial_number")}
        description={t("modals.reserve_serial_desc")}
        open={open}
        onOpenChange={() => setOpen(!open)}
      >
        <form onSubmit={handleSubmit(onSubmit)}>
          <SimpleGrid columns={{ base: 1, md: 2, lg: 3 }} gap="4">
            <BaseField error={errors.category_code?.message}>
              <Controller
                name="category_code"
                control={control}
                rules={{ required: t("translation:form.required") }}
                render={({ field }) => (
                  <BaseSelect
                    autoSelectSingle
                    label={t("modals.asset_category_prefix")}
                    loading={isFetchingCategories}
                    options={[
                      { label: t("modals.choose_category"), value: "" },
                      ...categoriesOptions,
                    ]}
                    placeholder={t("modals.category_code")}
                    w="full"
                    {...field}
                    value={field.value ? [field.value] : []}
                    onValueChange={(details) =>
                      field.onChange(details.value[0])
                    }
                  />
                )}
              />
            </BaseField>
            <BaseField error={errors.site_code?.message}>
              <Controller
                name="site_code"
                control={control}
                render={({ field }) => (
                  <BaseSelect
                    label={t("modals.site_code")}
                    loading={isFetchingSites}
                    options={[
                      { label: t("modals.choose_site"), value: "" },
                      ...sitesOptions,
                    ]}
                    placeholder={t("modals.site_code")}
                    w="full"
                    {...field}
                    value={field.value ? [field.value] : []}
                    onValueChange={(details) =>
                      field.onChange(details.value[0])
                    }
                  />
                )}
              />
            </BaseField>
            <BaseField
              label={t("modals.number_of_serials")}
              error={errors.count?.message}
            >
              <Input
                type="number"
                min={1}
                max={500}
                {...control.register("count", {
                  required: t("translation:form.required"),
                  min: { value: 1, message: t("translation:form.range", { min: 1, max: 500 }) },
                  max: { value: 500, message: t("translation:form.range", { min: 1, max: 500 }) },
                  valueAsNumber: true,
                })}
              />
            </BaseField>
            <GridItem colSpan={{ base: 1, lg: 3 }}>
              <Button type="submit" w="full" loading={isTemplateLoading}>
                {t("modals.generate_serial_number", {
                  count: currentCount || 0,
                })}
              </Button>
            </GridItem>
          </SimpleGrid>
        </form>
      </BaseDialog>
    </>
  );
}
