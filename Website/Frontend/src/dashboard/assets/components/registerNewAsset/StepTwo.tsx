import BaseField from "@/core/components/ui/form/BaseField";
import { Input, SimpleGrid, Textarea, VStack } from "@chakra-ui/react";
import { useFormContext } from "react-hook-form";
import type { AssetFormValues } from "./RegisterNewAssetModal";
import { useTranslation } from "react-i18next";

export default function StepTwo() {
  const { t } = useTranslation("assets");
  const {
    register,
    formState: { errors },
  } = useFormContext<AssetFormValues>();

  return (
    <VStack alignItems="stretch" gap={4}>
      <BaseField
        label={t("modals.form.specific_location")}
        error={errors.location_details?.message}
      >
        <Input
          placeholder={t("modals.form.specific_location")}
          {...register("location_details")}
        />
      </BaseField>
      <SimpleGrid columns={{ base: 1, lg: 2 }} gap={4}>
        <BaseField
          label={t("modals.form.installation_date")}
          error={errors.installation_date?.message}
        >
          <Input type="date" {...register("installation_date")} />
        </BaseField>
        <BaseField
          label={t("modals.form.warranty_expiry")}
          error={errors.warranty_expiry?.message}
        >
          <Input type="date" {...register("warranty_expiry")} />
        </BaseField>
      </SimpleGrid>
      <BaseField label={t("modals.form.notes")} error={errors.notes?.message}>
        <Textarea placeholder={t("modals.form.notes")} {...register("notes")} />
      </BaseField>
    </VStack>
  );
}
